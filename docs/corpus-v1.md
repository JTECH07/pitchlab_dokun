# Corpus v1 DOKUN — sources, licences et état (25/12/2026)

Objectif : constituer les données de base pour (a) un glossaire fiable avec prononciations tonées,
(b) la recherche sémantique (RAG), (c) à terme l'entraînement de nos propres modèles
(ASR fon/gun pour Voice, petit LLM FR↔fon/gun pour Bridge/assistant).

Les fichiers de données brutes vivent dans `storage/app/corpus/` (non versionnés, licence) ;
seuls les scripts d'extraction/import et ce manifeste sont dans le dépôt.

## Sources utilisées

| Source | Contenu | Volume | Licence | Fichier local |
|---|---|---|---|---|
| Dictionnaire Fongbe–Français (PDF déposé dans `/public`, 300 p., 2008) | Entrées FR → équivalents fon tonés | 6 794 vedettes FR, 17 058 équivalents, 11 168 termes fon uniques | **À vérifier** (auteur non identifié dans le PDF) — usage interne OK, diffusion à valider | `glossaire_dictionnaire_fon.jsonl` |
| Lexique Peace Corps Bénin (HF `wachinou/fongbe-guide-lexique`) | Lexique/phrases fon↔fr thématiques (leçons 5–14) | 1 784 entrées (orthographe sans tons) | Domaine public (Peace Corps) | `glossaire_peacecorps_fon.jsonl` |
| **J'aime Ma Langue — `JaimeMaLangue/JML-fon-speech-v1`** (MTDI/ASIN/IIDiA, Bénin) | Audio fon + transcriptions **tonales validées par des linguistes** | **127 574 clips transcrits, 745 locuteurs, ~269 h** (+ un pan non transcrit, ~52 Go d'audio au total) | CC BY 4.0 (attribution requise) | `jml_fon_transcripts.jsonl` (texte seul ; audio dans les tar HF) |
| Glossaire + contenus DOKUN existants | 18 termes glossaire, fiches artisans/savoir-faire/expériences | petit (démonstration) | DOKUN | base PostgreSQL dev |

Sources identifiées, non encore téléchargées :
- `Professor/fongbe-speech-zenodo` — 13 581 clips ASR fon (ALFFA + Zenodo), **CC0**, tons préservés.
- `African-Languages-Lab/fon-asr` et `gun-asr` — parole semi-spontanée fon/gun/baxi, CC BY 4.0 (accès manuel HF).
- `African-Languages-Lab/multi-open` — textes parallèles 31 langues dont fon (anglais cible).
- `beethogedeon/fongbe-speech-{male,female}` — ~6 500 clips (projet pyFongbe).
- WAXAL (Google) : **pas de fon** dans la liste des langues — non pertinent ici.

## Extraction du dictionnaire (scripts/)

`scripts/extract_fongbe_dictionary.py` : pdftotext → entrées FR découpées par lignes →
équivalents primaires (arrêt à la première sous-entrée française, heuristique par mots-outils) →
**décodage des tons** : l'encodage historique suffixe les voyelles ɛ/ɔ avec `B` (grave),
`C` (aigu), `D` (macron), `H` (caron) ; convertis en diacritiques Unicode combinants (NFC).
L'epsilon grec (U+03B5) est normalisé en ɛ (U+025B).

Qualité : ~0 code de ton résiduel sur 17 058 équivalents. Bruit résiduel mineur
(quelques fragments français pris comme équivalents, ex. « action d'attacher solidement ») —
un passage de validation par un locuteur fon est recommandé avant tout entraînement.

## Import en base

`php artisan dokun:import-glossary-corpus <fichier.jsonl>` (idempotent, contrainte
unique `local_term`+`language`) :

- 25/12/2026, base dev : glossaire **18 → 12 796 termes actifs**
  (11 168 dictionnaire + 1 610 Peace Corps uniques ajoutés ; le reste = doublons déjà présents).

## Retravail prononciation + catégories (25/12/2026)

Constats au départ : le bouton « écouter » du glossaire utilisait la synthèse vocale du
navigateur en français (tons faux sur le fon), le champ `pronunciation` des termes importés
recopiait le mot tel quel, et 12 778/12 796 termes n'avaient aucune catégorie.

- **Prononciation** (`App\Services\FonPronunciation`) : découpage syllabique déterministe
  fondé sur la phonologie fon (noyaux vocaliques, « ou » = un phonème, digraphes gb/kp/ny,
  attaque/coda), dans le même style que les 18 prononciations manuelles d'origine
  (`kou-a-bo`). Commande `dokun:fix-glossary-pronunciations` : régénère uniquement les
  termes où `pronunciation == local_term` (importés), jamais les manuels.
  Le bouton TTS navigateur a été **retiré** de la vue glossaire : pas de faux audio
  en attendant le modèle vocal DOKUN.
- **Catégories** : `dokun:categorize-glossary` (règles déterministes sur définition FR +
  contexte, clés : greeting/commerce/craft/place/body/food/animals/plants/nature/health/
  family/religion/time/home/general) puis `dokun:categorize-glossary-ai` (Gemini batché,
  définitions uniques FR, liste fermée). Résultat dev : **0 terme sans catégorie**
  (general 6 189 = verbes/adjectifs/concepts ; corps 689, artisanat 679, santé 617…).
  Les 18 termes curatés du seeder sont protégés des deux commandes.

## Datasets d'entraînement préparés

- **ASR (scripts/make_jml_splits.py)** : splits **locuteur-disjoints** du corpus JML
  (train 85 % / dev 7 % / test 8 % des locuteurs par hash) —
  train 103 781 clips (217 h, 636 locuteurs), dev 9 679 (21 h), test 14 114 (31 h)
  dans `storage/app/corpus/jml_splits/`. Audio à rapatrier depuis les tar HF au lancement.
- **LLM SFT (scripts/build_llm_sft_dataset.py)** : 22 842 exemples ChatML
  (FR→fon 14 000, fon→FR 4 842, prononciation syllabique 4 000) dans
  `storage/app/corpus/llm_sft_v1.jsonl`, seed déterministe.

## Ce que ça alimente, et la suite

1. **Glossaire public / Bridge** : prononciations tonées désormais disponibles en base (12,8k termes).
2. **RAG** : les 12,8k termes ne sont **pas encore ré-indexés** sémantiquement — il faut un
   embedding batch (endpoint `batchEmbedContents` ou provider local) pour éviter ~13k appels unitaires.
3. **Voice (ASR)** : fine-tuning d'un Whisper sur les splits JML ci-dessus
   (+ CC0 ALFFA/Zenodo en appoint), évaluation WER sur le split test locuteur-disjoint.
   Le gun reste à collecter (consentements + enregistrements terrain) : seul `gun-asr`
   existe en ouvert. **Prérequis lancement** : rapatriement des tar audio HF (52 Go
   ou sous-ensemble), GPU cloud ponctuel.
4. **Bridge/assistant (LLM)** : fine-tuning LoRA d'un petit modèle ouvert sur
   `llm_sft_v1.jsonl` + parallèle FR↔fon + conversations DOKUN consenties, évalué contre
   des traductions de référence validées par des locuteurs. Prérequis : validation humaine
   du corpus v1 (tons du dictionnaire, bruit d'extraction) et GPU.
5. **Prononciation/TTS** : la parole synthétique actuelle (navigateur, voix FR) est retirée du site.
   La vraie prononciation viendra soit d'audio humain par terme (collecte), soit d'un TTS
   entraîné sur JML — pas avant les étapes 3–4. En attendant, le découpage syllabique
   ci-dessus est le guide de lecture de référence.
5. **Consentement** : aucun champ consentement voix/image en base aujourd'hui — à ajouter
   avant toute collecte terrain utilisant des voix d'artisans dans l'entraînement.
