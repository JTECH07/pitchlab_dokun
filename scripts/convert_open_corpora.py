#!/usr/bin/env python3
"""Convertit les corpora ouverts Fon téléchargés en JSONL unifiés (storage/app/corpus/).

Sources :
  1. Lexique Peace Corps Bénin (parquet Hugging Face wachinou/fongbe-guide-lexique,
     domaine public) : glossaire fon<->fr thématique (orthographe sans tons).
  2. J'aime Ma Langue — JML-fon-speech-v1 (CC BY 4.0, transcribed.csv) :
     127k transcriptions fon tonales validées + métadonnées audio.

Usage :
    python3 scripts/convert_open_corpora.py slk_parquet.csv_placeholder
    python3 scripts/convert_open_corpora.py <peacecorps.parquet> <jml_transcribed.csv>
Les arguments sont optionnels : seuls les fichiers présents sont convertis.
Nécessite pyarrow pour le parquet (pip install pyarrow).
"""
import csv
import json
import sys
from pathlib import Path

OUT_DIR = Path("storage/app/corpus")


def convert_peacecorps(parquet_path: Path) -> Path:
    import pyarrow.parquet as pq  # import paresseux : requis seulement pour cette source

    table = pq.read_table(parquet_path)
    data = table.to_pydict()
    out = OUT_DIR / "glossaire_peacecorps_fon.jsonl"
    rows = 0
    with out.open("w", encoding="utf-8") as f:
        for i in range(table.num_rows):
            fon = (data["fon"][i] or "").strip()
            fr = (data["francais"][i] or "").strip()
            if not fon or not fr:
                continue
            context = " / ".join(
                str(data[k][i]).strip() for k in ("theme", "categorie") if str(data[k][i] or "").strip()
            ) or None
            f.write(json.dumps({
                "local_term": fon,
                "language": "fon",
                "pronunciation": fon,
                "definition_fr": fr,
                "context_fr": context,
                "source": "peace-corps-lexicon",
            }, ensure_ascii=False) + "\n")
            rows += 1
    print(f"Peace Corps : {rows} entrées -> {out}")
    return out


def convert_jml(csv_path: Path) -> Path:
    out = OUT_DIR / "jml_fon_transcripts.jsonl"
    rows = 0
    with csv_path.open(encoding="utf-8") as src, out.open("w", encoding="utf-8") as f:
        for row in csv.DictReader(src):
            text = (row.get("transcription") or "").strip()
            if not text:
                continue
            try:
                duration = float(row.get("duration") or 0)
            except ValueError:
                duration = 0.0
            f.write(json.dumps({
                "text_fon": text,
                "speaker_id": row.get("speaker_id"),
                "duration_seconds": duration,
                "audio_path": row.get("audio_path"),
                "source": "jml-fon-speech-v1",
            }, ensure_ascii=False) + "\n")
            rows += 1
    print(f"JML transcrit : {rows} phrases -> {out}")
    return out


def main(argv: list[str]) -> int:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    parquet = Path(argv[1]) if len(argv) > 1 else None
    jml_csv = Path(argv[2]) if len(argv) > 2 else None
    if parquet and parquet.exists():
        convert_peacecorps(parquet)
    if jml_csv and jml_csv.exists():
        convert_jml(jml_csv)
    if not (parquet and parquet.exists()) and not (jml_csv and jml_csv.exists()):
        print(__doc__)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv))
