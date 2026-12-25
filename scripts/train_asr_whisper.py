#!/usr/bin/env python3
"""Fine-tuning Whisper (ASR) pour le fon du Bénin, sur les splits JML préparés.

Prérequis (machine GPU) : voir docs/training.md — torch, transformers, datasets,
jiwer, et les fichiers audio extraits sous --audio-root.

Exemples :
    # Smoke test sur le seul tar téléchargé (sous-ensemble présent localement)
    python3 scripts/train_asr_whisper.py --max-clips 500 --epochs 1 \
        --output storage/app/corpus/models/whisper-fon-smoke

    # Entraînement complet (audio JML entièrement rapatrié)
    python3 scripts/train_asr_whisper.py --epochs 3 \
        --output storage/app/corpus/models/whisper-fon-v1
"""
import argparse
import json
from pathlib import Path


def load_split(manifest_dir: Path, split: str, audio_root: Path, max_clips: int | None) -> list[dict]:
    path = manifest_dir / f"{split}.jsonl"
    rows = []
    skipped = 0
    for line in path.read_text(encoding="utf-8").splitlines():
        if not line.strip():
            continue
        row = json.loads(line)
        audio = audio_root / row["audio_path"]
        if not audio.exists():
            skipped += 1
            continue
        rows.append({"audio": str(audio), "text": row["text_fon"]})
        if max_clips and len(rows) >= max_clips:
            break
    print(f"{split} : {len(rows)} clips utilisables ({skipped} audios absents ignorés)")
    return rows


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--manifest-dir", type=Path, default=Path("storage/app/corpus/jml_splits"))
    parser.add_argument("--audio-root", type=Path, default=Path("storage/app/corpus/audio/jml"))
    parser.add_argument("--model", default="openai/whisper-small")
    parser.add_argument("--output", type=Path, default=Path("storage/app/corpus/models/whisper-fon-v1"))
    parser.add_argument("--epochs", type=float, default=3.0)
    parser.add_argument("--lr", type=float, default=1e-5)
    parser.add_argument("--batch", type=int, default=16)
    parser.add_argument("--max-clips", type=int, default=None, help="Sous-ensemble par split (smoke test)")
    args = parser.parse_args()

    import torch
    from datasets import Dataset
    from transformers import (
        DataCollatorForSeq2Seq,
        Seq2SeqTrainer,
        Seq2SeqTrainingArguments,
        WhisperForConditionalGeneration,
        WhisperProcessor,
    )

    processor = WhisperProcessor.from_pretrained(args.model)
    model = WhisperForConditionalGeneration.from_pretrained(args.model)
    model.config.forced_decoder_ids = None
    model.generation_config.language = "fon"  # pehra : sera ignoré si le tokenizer n'a pas ce token

    train_rows = load_split(args.manifest_dir, "train", args.audio_root, args.max_clips)
    dev_rows = load_split(args.manifest_dir, "dev", args.audio_root, args.max_clips)
    if not train_rows:
        raise SystemExit("Aucun audio d'entraînement trouvé — rapatrier les tar JML (voir docs/training.md).")

    def featurize(batch):
        audio = batch["audio"]
        inputs = processor.feature_extractor(audio, sampling_rate=16000)
        labels = processor.tokenizer(batch["text"]).input_ids
        return {"input_features": inputs["input_features"], "labels": labels}

    train_ds = Dataset.from_list(train_rows).map(featurize, remove_columns=["audio", "text"], num_proc=4)
    eval_ds = Dataset.from_list(dev_rows).map(featurize, remove_columns=["audio", "text"], num_proc=4) if dev_rows else None

    def compute_metrics(eval_pred):
        import jiwer  # pip install jiwer

        pred_ids, label_ids = eval_pred
        pred_ids = [p[p >= 0] if hasattr(p, "__iter__") else p for p in pred_ids]
        label_ids = [[x if x >= 0 else processor.tokenizer.pad_token_id for x in ids] for ids in label_ids]
        preds = processor.batch_decode(pred_ids, skip_special_tokens=True)
        refs = processor.batch_decode(label_ids, skip_special_tokens=True)
        return {"wer": jiwer.wer(refs, preds)}

    training_args = Seq2SeqTrainingArguments(
        output_dir=str(args.output),
        per_device_train_batch_size=args.batch,
        gradient_accumulation_steps=2,
        num_train_epochs=args.epochs,
        learning_rate=args.lr,
        warmup_ratio=0.1,
        logging_steps=50,
        save_strategy="epoch",
        eval_strategy="epoch" if eval_ds is not None else "no",
        predict_with_generate=True,
        generation_max_length=225,
        fp16=torch.cuda.is_available(),
        report_to=[],
        dataloader_num_workers=4,
        remove_unused_columns=False,
    )

    trainer = Seq2SeqTrainer(
        args=training_args,
        model=model,
        train_dataset=train_ds,
        eval_dataset=eval_ds,
        data_collator=DataCollatorForSeq2Seq(processor.feature_extractor, model=model),
        processing_class=processor,
        compute_metrics=compute_metrics if eval_ds is not None else None,
    )
    trainer.train()
    trainer.save_model(str(args.output / "final"))
    processor.save_pretrained(str(args.output / "final"))
    print(f"Modèle sauvegardé dans {args.output / 'final'}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
