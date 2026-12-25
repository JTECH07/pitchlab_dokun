#!/usr/bin/env bash
# Bootstrap d'un pod RunPod (image PyTorch) pour les entraînements DOKUN.
# Idempotent : peut être relancé, les fichiers déjà présents sont sautés.
#
# Usage (depuis la racine du dépôt, sur le pod) :
#   bash scripts/runpod_setup.sh            # installe les deps + rapatrie l'audio JML transcrit
#   SKIP_DOWNLOAD=1 bash scripts/runpod_setup.sh   # deps uniquement (audio déjà en place)
#
# Ensuite :
#   bash scripts/runpod_smoke.sh            # smoke tests ASR + LLM (petits sous-ensembles)
#   python3 scripts/train_asr_whisper.py --epochs 3 --output storage/app/corpus/models/whisper-fon-v1
#   python3 scripts/train_llm_lora.py --base-model Qwen/Qwen2.5-7B-Instruct --qlora --epochs 3 \
#       --output storage/app/corpus/models/dokun-llm-v1
set -euo pipefail

cd "$(dirname "$0")/.."
AUDIO_ROOT="storage/app/corpus/audio/jml"
mkdir -p "$AUDIO_ROOT" storage/app/corpus/models

echo "== GPU =="
if command -v nvidia-smi >/dev/null 2>&1; then
    nvidia-smi --query-gpu=name,memory.total --format=csv,noheader
else
    echo "ATTENTION : pas de GPU détecté (nvidia-smi absent) — entraînement impossible sur ce pod."
fi

echo "== Dépendances Python =="
python3 -m pip install --quiet -r requirements-training.txt
python3 -c "import torch, transformers, peft, datasets; print('torch', torch.__version__, '| CUDA:', torch.cuda.is_available())"

if [ "${SKIP_DOWNLOAD:-0}" != "1" ]; then
    echo "== Audio JML transcrit (12 tar, ~24 Go — les tar non transcrits ne sont pas nécessaires) =="
    for i in 000 001 002 003 004 005 006 007 008 009 010 011; do
        if [ -d "$AUDIO_ROOT/audio/transcribed" ] && ls "$AUDIO_ROOT/audio/transcribed"/*.wav >/dev/null 2>&1 && [ -f "$AUDIO_ROOT/.tar_${i}.done" ]; then
            echo "tar $i : déjà extrait, ignoré"
            continue
        fi
        echo "tar $i : téléchargement + extraction…"
        curl -sL "https://huggingface.co/datasets/JaimeMaLangue/JML-fon-speech-v1/resolve/main/audio_transcribed_${i}.tar" \
          | tar -xf - -C "$AUDIO_ROOT"
        touch "$AUDIO_ROOT/.tar_${i}.done"
    done
fi

echo "== Vérification manifests <-> fichiers audio =="
python3 - << 'PY'
import json
from pathlib import Path

root = Path("storage/app/corpus/audio/jml")
total_missing = 0
for split in ("train", "dev", "test"):
    manifest = Path(f"storage/app/corpus/jml_splits/{split}.jsonl")
    if not manifest.exists():
        print(f"{split} : manifest absent ({manifest})")
        continue
    rows = [json.loads(l) for l in manifest.read_text(encoding="utf-8").splitlines() if l.strip()]
    present = sum(1 for r in rows if (root / r["audio_path"]).exists())
    print(f"{split} : {present}/{len(rows)} audios présents")
    total_missing += len(rows) - present
if total_missing:
    print(f"ATTENTION : {total_missing} audios manquants (tar non rapatriés ?) — l'entraînement utilisera le sous-ensemble présent.")
PY

echo "== Prêt. Étapes suivantes =="
echo "  bash scripts/runpod_smoke.sh   # smoke tests rapides ASR + LLM"
echo "  (voir docs/training.md pour les runs complets)"
