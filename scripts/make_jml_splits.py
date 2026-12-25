#!/usr/bin/env python3
"""Découpe le corpus JML-fon-speech-v1 (transcribed.csv) en splits ASR
locuteur-disjoints (train/dev/test) : un même locuteur ne peut pas apparaître
dans deux splits, sinon l'évaluation serait optimiste et invalide.

Usage :
    python3 scripts/make_jml_splits.py [chemin/transcribed.csv]
Sortie : storage/app/corpus/jml_splits/{train,dev,test}.jsonl
L'audio correspondant est dans les tar du dataset HF
JaimeMaLangue/JML-fon-speech-v1 (audio/transcribed/<id>.wav), à rapatrier
lors du lancement de l'entraînement Whisper.
"""
import csv
import hashlib
import json
import sys
from pathlib import Path

OUT_DIR = Path("storage/app/corpus/jml_splits")


def split_for_speaker(speaker_id: str) -> str:
    bucket = int(hashlib.md5(speaker_id.encode()).hexdigest()[:8], 16) % 100
    if bucket < 85:
        return "train"
    if bucket < 92:
        return "dev"
    return "test"


def iter_rows(src: Path):
    """Accepte transcribed.csv (HF) ou jml_fon_transcripts.jsonl (converti)."""
    if src.suffix == ".jsonl":
        for line in src.read_text(encoding="utf-8").splitlines():
            if line.strip():
                row = json.loads(line)
                yield {
                    "audio_path": row.get("audio_path"),
                    "text": row.get("text_fon") or "",
                    "speaker_id": row.get("speaker_id") or "",
                    "duration": row.get("duration_seconds") or 0,
                }
    else:
        with src.open(encoding="utf-8") as f:
            for row in csv.DictReader(f):
                yield {
                    "audio_path": row.get("audio_path"),
                    "text": row.get("transcription") or "",
                    "speaker_id": row.get("speaker_id") or "",
                    "duration": row.get("duration") or 0,
                }


def main() -> int:
    src = Path(sys.argv[1]) if len(sys.argv) > 1 else Path("storage/app/corpus/jml_fon_transcripts.jsonl")
    if not src.exists():
        print(f"Source introuvable : {src} (télécharger transcribed.csv depuis HF JaimeMaLangue/JML-fon-speech-v1 puis convertir)")
        return 1

    OUT_DIR.mkdir(parents=True, exist_ok=True)
    counts = {"train": [0, 0.0], "dev": [0, 0.0], "test": [0, 0.0]}
    files = {name: (OUT_DIR / f"{name}.jsonl").open("w", encoding="utf-8") for name in counts}

    for row in iter_rows(src):
        text = row["text"].strip()
        if not text:
            continue
        split = split_for_speaker(row["speaker_id"])
        try:
            duration = float(row["duration"])
        except (TypeError, ValueError):
            duration = 0.0
        files[split].write(json.dumps({
            "audio_path": row["audio_path"],
            "text_fon": text,
            "speaker_id": row["speaker_id"],
            "duration_seconds": duration,
        }, ensure_ascii=False) + "\n")
        counts[split][0] += 1
        counts[split][1] += duration

    for fh in files.values():
        fh.close()

    for name, (n, dur) in counts.items():
        print(f"{name} : {n} clips, {dur / 3600:.1f} h -> {OUT_DIR / (name + '.jsonl')}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
