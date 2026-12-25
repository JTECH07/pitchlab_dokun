#!/usr/bin/env bash
# Smoke tests d'entraînement (petits sous-ensembles) — validation de bout en bout
# de la chaîne avant les runs complets. À lancer après scripts/runpod_setup.sh.
set -euo pipefail

cd "$(dirname "$0")/.."

echo "== Smoke ASR (Whisper, sous-ensemble local) =="
python3 scripts/train_asr_whisper.py \
    --max-clips 500 --epochs 1 \
    --output storage/app/corpus/models/whisper-fon-smoke

echo "== Smoke LLM (LoRA QLoRA, 2 000 exemples) =="
python3 scripts/train_llm_lora.py \
    --base-model Qwen/Qwen2.5-7B-Instruct --qlora \
    --max-examples 2000 --epochs 1 \
    --output storage/app/corpus/models/dokun-llm-smoke

echo "== Smoke terminés : modèles dans storage/app/corpus/models/ =="
