#!/usr/bin/env python3
"""Construit le dataset SFT v1 (ChatML) pour le futur modèle ƉƆKUN from scratch-agnostic :
traduction FR<->fon et prononciation syllabique, à partir des corpus glossaire JSONL
(échantillonnage déterministe, seed 42). Aucun contenu de conversations utilisateur.

Tâches :
  - fr_to_fon   : « Comment dit-on en fon : « X » ? » -> équivalent fon toné
  - fon_to_fr   : « Que signifie « Y » en fon ? » -> définition française
  - pronunciation : découpage syllabique d'un mot fon (même algorithme que
                     App\\Services\\FonPronunciation côté PHP)

Usage :
    python3 scripts/build_llm_sft_dataset.py
Sortie : storage/app/corpus/llm_sft_v1.jsonl (+ stats)
"""
import json
import random
import re
import unicodedata
from pathlib import Path

CORPUS = Path("storage/app/corpus")
SYSTEM = (
    "Tu es l'assistant culturel ƉƆKUN du Bénin. Tu traduis fidèlement entre le français "
    "et le fon (langue tonale du Bénin, orthographe officielle : ɖ ɛ ɔ et tons). "
    "Tu ne connais que ce qui t'es donné : si tu ne sais pas, dis-le."
)

VOWEL_BASES = set("aeiouɛɔ")
ACCENT_MAP = {}
for _base, _accs in {
    "a": "àáâäāă", "e": "èéêëēĕ", "i": "ìíîïīĭ",
    "o": "òóôöōŏ", "u": "ùúûüūŭ", "ɛ": "ɛ̀ɛ́ɛ̄ɛ̌", "ɔ": "ɔ̀ɔ́ɔ̄ɔ̌",
}.items():
    for _c in _accs:
        ACCENT_MAP[_c] = _base


def base_of(unit: str) -> str:
    return ACCENT_MAP.get(unit[0], unit[0])


def tokenize(word: str) -> list[str]:
    chars = list(word)
    units, i = [], 0
    while i < len(chars):
        ch = chars[i]
        if unicodedata.category(ch).startswith("M") and units:
            units[-1] += ch
            i += 1
            continue
        if not ch.isalpha():
            i += 1
            continue
        pair = ch + (chars[i + 1] if i + 1 < len(chars) else "")
        if pair in ("gb", "kp", "ny"):
            units.append(pair)
            i += 2
            continue
        units.append(ch)
        i += 1
    return units


def syllabify(term: str) -> str:
    words = term.lower().split()
    out_words = []
    for word in words:
        units = tokenize(word)
        nuclei, i = [], 0
        while i < len(units):
            if base_of(units[i]) not in VOWEL_BASES:
                i += 1
                continue
            nxt = units[i + 1] if i + 1 < len(units) else None
            if nxt and base_of(nxt) in VOWEL_BASES and (
                (base_of(units[i]) == "o" and base_of(nxt) == "u") or base_of(units[i]) == base_of(nxt)
            ):
                nuclei.append((i, i + 1))
                i += 2
            else:
                nuclei.append((i, i))
                i += 1
        if not nuclei:
            out_words.append("".join(units))
            continue
        syllables, cursor = [], 0
        for v_start, v_end in nuclei:
            consonants = v_start - cursor
            onset = consonants if not syllables else (1 if consonants >= 1 else 0)
            if syllables and consonants > 1:
                syllables[-1] += "".join(units[cursor : cursor + consonants - 1])
            syllables.append("".join(units[v_start - onset : v_end + 1]))
            cursor = v_end + 1
        if cursor < len(units):
            syllables[-1] += "".join(units[cursor:])
        out_words.append("-".join(syllables))
    return " ".join(out_words)


def load_jsonl(path: Path) -> list[dict]:
    if not path.exists():
        return []
    return [json.loads(l) for l in path.read_text(encoding="utf-8").splitlines() if l.strip()]


def example(user: str, assistant: str) -> dict:
    return {"messages": [
        {"role": "system", "content": SYSTEM},
        {"role": "user", "content": user},
        {"role": "assistant", "content": assistant},
    ]}


def main() -> int:
    rng = random.Random(42)
    dictionary = load_jsonl(CORPUS / "glossaire_dictionnaire_fon.jsonl")
    peacecorps = load_jsonl(CORPUS / "glossaire_peacecorps_fon.jsonl")
    pairs = [(r["definition_fr"], r["local_term"]) for r in dictionary + peacecorps
             if r.get("definition_fr") and r.get("local_term")]

    rng.shuffle(pairs)
    fr_to_fon = pairs[:14000]
    fon_to_fr = pairs[14000:20000] if len(pairs) > 14000 else pairs[:6000]

    terms = list({r["local_term"] for r in dictionary})
    rng.shuffle(terms)
    pron_terms = [t for t in terms if any(base_of(c) in VOWEL_BASES for c in t if c.isalpha())][:4000]

    examples = []
    for fr, fon in fr_to_fon:
        examples.append(example(f"Comment dit-on en fon : « {fr} » ?", f"En fon, on dit : {fon}"))
    for fr, fon in fon_to_fr:
        examples.append(example(f"Que signifie « {fon} » en fon ?", f"« {fon} » signifie : {fr}"))
    for term in pron_terms:
        examples.append(example(
            f"Comment prononce-t-on « {term} » en fon ? Découpe-le en syllabes.",
            f"{term} se prononce : {syllabify(term)}",
        ))

    rng.shuffle(examples)
    out = CORPUS / "llm_sft_v1.jsonl"
    with out.open("w", encoding="utf-8") as f:
        for ex in examples:
            f.write(json.dumps(ex, ensure_ascii=False) + "\n")

    print(f"FR->fon : {len(fr_to_fon)} | fon->FR : {len(fon_to_fr)} | prononciation : {len(pron_terms)}")
    print(f"Total SFT v1 : {len(examples)} exemples -> {out}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
