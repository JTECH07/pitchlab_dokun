# Entraînement des modèles DOKUN — guide de lancement

État au 25/12/2026 : datasets prêts (voir `corpus-v1.md`), scripts prêts, **aucun GPU sur la
machine de développement** (pas de `nvidia-smi`, 7,6 Go de RAM). Les entraînements se lancent
donc sur un GPU cloud ponctuel (compte de l'équipe à créer : RunPod, Vast.ai, Hugging Face
Spaces GPU, etc. — GPU visé : ≥16 Go VRAM pour Whisper-small en bf16, 24 Go pour le LLM 7B en QLoRA).

## 0. RunPod — lancement en 6 étapes (voie retenue le 25/12/2026)

1. Créer un compte RunPod et ajouter des crédits (budget indicatif à prévoir :
   ~10–20 USD pour les smoke tests + les deux entraînements complets).
2. Créer un pod : GPU **≥ 16 Go VRAM** (L4/A10/A5000 ; 24 Go pour le LLM en QLoRA),
   **volume ≥ 80 Go** (audio JML transcrit ~24 Go + modèles), template **PyTorch**.
3. Sur le pod, cloner ce dépôt sur le volume, puis lancer le bootstrap (idempotent) :

   ```bash
   bash scripts/runpod_setup.sh        # deps + audio JML (12 tar transcrits, ~24 Go)
   bash scripts/runpod_smoke.sh        # validation bout-en-bout (ASR 500 clips, LLM 2 000 ex.)
   ```

4. Runs complets (commandes des sections 2–3 ci-dessous).
5. Récupérer les modèles depuis le pod avant de le détruire :
   `storage/app/corpus/models/whisper-fon-v1/` et `dokun-llm-v1/`
   (rsync/scp vers la machine de dev, ou upload Hugging Face privé).
6. Arrêter/détruire le pod dès la récupération faite (facturation à l'heure).

Ordres de grandeur (estimations à confirmer au smoke test) : Whisper-small sur 127k clips
≈ 6–12 h ; LoRA 7B sur 23k exemples ≈ 1–2 h. Tout résultat intermédiaire est sauvegardé
par epoch dans les dossiers `models/…`.

## 1. Préparer les données sur la machine GPU

```bash
pip install -r requirements-training.txt
mkdir -p storage/app/corpus/audio/jml
# Audio JML transcrit : les 12 tar audio_transcribed_000..011.tar du dataset HF
# JaimeMaLangue/JML-fon-speech-v1 (CC BY 4.0 — attribution requise)
for i in 000 001 002 003 004 005 006 007 008 009 010 011; do
  curl -L "https://huggingface.co/datasets/JaimeMaLangue/JML-fon-speech-v1/resolve/main/audio_transcribed_${i}.tar" \
    | tar -xf - -C storage/app/corpus/audio/jml
done
```

Les manifests (splits locuteur-disjoints) sont déjà générés :
`storage/app/corpus/jml_splits/{train,dev,test}.jsonl`.
`storage/app/corpus/llm_sft_v1.jsonl` (22 842 exemples) est déjà prêt. Si les JSONL ne sont
pas présents sur la machine GPU, régénérer : `python3 scripts/extract_fongbe_dictionary.py`,
`python3 scripts/convert_open_corpora.py <parquet> <transcribed.csv>`,
`python3 scripts/make_jml_splits.py`, `python3 scripts/build_llm_sft_dataset.py`.

## 2. ASR fon (Voice) — Whisper fine-tuné

Smoke test (sous-ensemble déjà rapatrié, ~1 epoch courte) :

```bash
python3 scripts/train_asr_whisper.py --max-clips 500 --epochs 1 \
  --output storage/app/corpus/models/whisper-fon-smoke
```

Entraînement complet (127k clips, ~269 h ; estimation : quelques heures sur GPU milieu de gamme) :

```bash
python3 scripts/train_asr_whisper.py --model openai/whisper-small --epochs 3 \
  --output storage/app/corpus/models/whisper-fon-v1
```

Évaluation : WER loggué par epoch sur le split dev ; qualité finale mesurée sur le split
test locuteur-disjoint (jamais vu en entraînement).

## 3. LLM DOKUN (Bridge / assistant / recommandations) — LoRA

```bash
# Smoke test
python3 scripts/train_llm_lora.py --base-model Qwen/Qwen2.5-7B-Instruct \
  --qlora --max-examples 2000 --epochs 1 \
  --output storage/app/corpus/models/dokun-llm-smoke

# Complet
python3 scripts/train_llm_lora.py --base-model Qwen/Qwen2.5-7B-Instruct \
  --qlora --epochs 3 --output storage/app/corpus/models/dokun-llm-v1
```

Évaluation avant tout déploiement : jeu de test de traductions FR↔fon validées par des
locuteurs (chrF/BLEU + relecture humaine sur échantillon), jamais les phrases d'entraînement.

## 4. Déploiement (après validation seulement)

- **Whisper-fon** → provider de transcription Voice (remplace/complète Gemini, repli conservé).
- **LoRA fusionné** → endpoint de génération interne appelé par `DokunAssistantService`
  et le Bridge, derrière un flag de config, avec repli Gemini automatique en cas d'erreur.
- Ré-indexer le RAG après tout changement de glossaire (`php artisan dokun:index-knowledge`).
