#!/usr/bin/env python3
"""Extrait le Dictionnaire Fongbe-Français (PDF déposé dans /public) en corpus JSONL.

Format d'une entrée dans le PDF :  « motfrançais - équivalentfon - sous-entrée - fon »

L'encodage historique du document code les tons des voyelles ɛ/ɔ (absentes
des polices accentuées de 2008) par des lettres capitales en suffixe :
    B = ton bas (grave)   C = ton haut (aigu)
    D = ton moyen (macron) H = ton bas-haut (caron)
Ce script décode ces suffixes en diacritiques Unicode combinants (NFC).

Sortie : un JSONL, une ligne par équivalent fon primaire :
    {"local_term": ..., "language": "fon", "pronunciation": ...,
     "definition_fr": ..., "context_fr": null, "source": "fongbe-dictionary-pdf"}

Usage :
    python3 scripts/extract_fongbe_dictionary.py [pdf] [sortie.jsonl]
    (défauts : public/Fongbe Dictionnaire - Copie.pdf ->
               storage/app/corpus/glossaire_dictionnaire_fon.jsonl)
Requiert pdftotext (poppler) dans le PATH.
"""
import json
import re
import subprocess
import sys
import unicodedata
from pathlib import Path

VOWELS = set("aeiouàáâäèéêëìíîïòóôöùúûüɛɔ") | {"ε"}  # ε = epsilon grec (U+03B5) utilisé pour ɛ (U+025B)
TONE_SUFFIX = {"B": "̀", "C": "́", "D": "̄", "H": "̌"}  # grave, aigu, macron, caron (U+0300/0301/0304/030C)

FR_STOPWORDS = {
    "le", "la", "les", "des", "du", "de", "un", "une", "être", "en", "dans",
    "sur", "pour", "par", "avec", "sans", "sous", "chez", "au", "aux", "à",
    "quelqu'un", "quelque", "quelqu", "se", "sa", "son", "ses", "ou",
}


def decode_tones(text: str) -> str:
    """ŋ/ɛ/ɔ + B|C|D|H -> voyelle accentuée Unicode (NFC)."""
    out = []
    i = 0
    while i < len(text):
        ch = text[i]
        if ch in VOWELS and i + 1 < len(text) and text[i + 1] in TONE_SUFFIX:
            base = "ɛ" if ch == "ε" else unicodedata.normalize("NFD", ch)[0]
            out.append(base + TONE_SUFFIX[text[i + 1]])
            i += 2
            continue
        out.append("ɛ" if ch == "ε" else ch)
        i += 1
    return unicodedata.normalize("NFC", "".join(out))


def looks_french(segment: str) -> bool:
    tokens = re.findall(r"[a-zàâäéèêëîïôöùûüÿç']+", segment.lower())
    if len(tokens) < 2:
        return False
    return any(t in FR_STOPWORDS for t in tokens)


HEADWORD_RE = re.compile(
    r"^([a-zàâäéèêëîïôöùûüÿçœæ][a-zàâäéèêëîïôöùûüÿçœæ0-9'’\-]*"
    r"(?:\s+[a-zàâäéèêëîïôöùûüÿçœæ][a-zàâäéèêëîïôöùûüÿçœæ0-9'’\-]*){0,2})\s+-\s+(.+)$"
)


def is_noise(line: str) -> bool:
    s = line.strip()
    return (
        s in ("", "Benin", "Bénin")
        or (len(s) == 1 and s.isupper())
        or s.startswith("L'alphabet")
    )


def primary_equivalents(rest: str) -> list[str]:
    # Séparateur d'équivalents : espace(s) + tiret, espace optionnelle ensuite
    # (« - mot » et « -mot » existent tous deux dans le PDF mis en page).
    segments = [seg.strip(" -").strip() for seg in re.split(r"\s+-\s*", rest)]
    segments = [s for s in segments if s]
    primary = []
    for seg in segments:
        if looks_french(seg):
            if primary:
                break
            continue  # sous-entrée d'abord : chercher le premier équivalent fon plus loin
        primary.append(seg)
    return primary


def main() -> int:
    pdf = Path(sys.argv[1]) if len(sys.argv) > 1 else Path("public/Fongbe Dictionnaire - Copie.pdf")
    out = Path(sys.argv[2]) if len(sys.argv) > 2 else Path("storage/app/corpus/glossaire_dictionnaire_fon.jsonl")

    raw = subprocess.run(
        ["pdftotext", "-layout", str(pdf), "-"],
        check=True, capture_output=True, text=True, encoding="utf-8", errors="replace",
    ).stdout

    entries: list[str] = []
    current = ""
    for line in raw.splitlines():
        if is_noise(line):
            continue
        stripped = line.strip()
        if HEADWORD_RE.match(stripped):
            if current:
                entries.append(current)
            current = stripped
        elif current:
            current += " " + stripped
    if current:
        entries.append(current)

    rows = []
    for entry in entries:
        m = HEADWORD_RE.match(entry)
        if not m:
            continue
        headword, rest = m.group(1).strip(), m.group(2).strip()
        for fon in primary_equivalents(rest):
            decoded = decode_tones(fon).strip()
            if not decoded or len(decoded) < 2:
                continue
            rows.append({
                "local_term": decoded,
                "language": "fon",
                "pronunciation": decoded,
                "definition_fr": headword,
                "context_fr": None,
                "source": "fongbe-dictionary-pdf",
            })

    out.parent.mkdir(parents=True, exist_ok=True)
    with out.open("w", encoding="utf-8") as f:
        for row in rows:
            f.write(json.dumps(row, ensure_ascii=False) + "\n")

    print(f"Entrées détectées : {len(entries)} | équivalents fon primaires : {len(rows)} -> {out}")
    for row in rows[:8]:
        print(" ", row["definition_fr"], "->", row["local_term"])
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
