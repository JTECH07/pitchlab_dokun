#!/usr/bin/env python3
"""Fine-tuning LoRA d'un petit LLM ouvert sur le SFT ƉƆKUN v1 (FR<->fon, prononciation).

Prérequis (machine GPU ≥16 Go VRAM, idéalement 24 Go en QLoRA) : voir docs/training.md.

Exemples :
    python3 scripts/train_llm_lora.py --base-model Qwen/Qwen2.5-7B-Instruct \
        --max-examples 2000 --epochs 1 --output storage/app/corpus/models/dokun-llm-smoke

    python3 scripts/train_llm_lora.py --base-model Qwen/Qwen2.5-7B-Instruct \
        --epochs 3 --output storage/app/corpus/models/dokun-llm-v1
"""
import argparse
import json
from pathlib import Path


def build_features(tokenizer, examples: list[dict], max_len: int) -> list[dict]:
    features = []
    for ex in examples:
        messages = ex["messages"]
        if hasattr(tokenizer, "apply_chat_template"):
            ids = tokenizer.apply_chat_template(messages, tokenize=True, add_generation_prompt=False)
        else:
            ids = []
            for msg in messages:
                ids += tokenizer(f"<|{msg['role']}|>\n{msg['content']}", add_special_tokens=False)["input_ids"]
            ids += [tokenizer.eos_token_id]
        features.append({"input_ids": ids[:max_len], "labels": ids[:max_len]})
    return features


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--data", type=Path, default=Path("storage/app/corpus/llm_sft_v1.jsonl"))
    parser.add_argument("--base-model", required=True, help="Modèle ouvert, ex. Qwen/Qwen2.5-7B-Instruct")
    parser.add_argument("--output", type=Path, default=Path("storage/app/corpus/models/dokun-llm-v1"))
    parser.add_argument("--epochs", type=float, default=3.0)
    parser.add_argument("--lr", type=float, default=1e-4)
    parser.add_argument("--batch", type=int, default=4)
    parser.add_argument("--max-len", type=int, default=512)
    parser.add_argument("--max-examples", type=int, default=None)
    parser.add_argument("--qlora", action="store_true", help="Chargement 4-bit (GPU 16 Go)")
    args = parser.parse_args()

    import torch
    from datasets import Dataset
    from peft import LoraConfig, get_peft_model, prepare_model_for_kbit_training
    from transformers import AutoModelForCausalLM, AutoTokenizer, BitsAndBytesConfig, Trainer, TrainingArguments

    lines = [l for l in args.data.read_text(encoding="utf-8").splitlines() if l.strip()]
    examples = [json.loads(l) for l in lines]
    if args.max_examples:
        examples = examples[: args.max_examples]
    print(f"Exemples SFT : {len(examples)}")

    tokenizer = AutoTokenizer.from_pretrained(args.base_model)
    if tokenizer.pad_token is None:
        tokenizer.pad_token = tokenizer.eos_token

    quant = BitsAndBytesConfig(load_in_4bit=True, bnb_4bit_compute_dtype=torch.bfloat16) if args.qlora else None
    model = AutoModelForCausalLM.from_pretrained(
        args.base_model,
        quantization_config=quant,
        torch_dtype=torch.bfloat16 if torch.cuda.is_available() else torch.float32,
        device_map="auto",
    )
    if args.qlora:
        model = prepare_model_for_kbit_training(model)

    model = get_peft_model(model, LoraConfig(
        r=16,
        lora_alpha=32,
        lora_dropout=0.05,
        target_modules=["q_proj", "k_proj", "v_proj", "o_proj", "gate_proj", "up_proj", "down_proj"],
        task_type="CAUSAL_LM",
    ))

    features = build_features(tokenizer, examples, args.max_len)
    dataset = Dataset.from_list(features)

    def collate(batch):
        maxlen = max(len(b["input_ids"]) for b in batch)
        pad = tokenizer.pad_token_id
        input_ids, labels, attention = [], [], []
        for b in batch:
            n = len(b["input_ids"])
            input_ids.append(b["input_ids"] + [pad] * (maxlen - n))
            labels.append(b["labels"] + [-100] * (maxlen - n))
            attention.append([1] * n + [0] * (maxlen - n))
        return {
            "input_ids": torch.tensor(input_ids),
            "labels": torch.tensor(labels),
            "attention_mask": torch.tensor(attention),
        }

    training_args = TrainingArguments(
        output_dir=str(args.output),
        per_device_train_batch_size=args.batch,
        gradient_accumulation_steps=4,
        num_train_epochs=args.epochs,
        learning_rate=args.lr,
        warmup_ratio=0.05,
        logging_steps=20,
        save_strategy="epoch",
        bf16=torch.cuda.is_available(),
        report_to=[],
        remove_unused_columns=False,
    )

    trainer = Trainer(
        args=training_args,
        model=model,
        train_dataset=dataset,
        data_collator=collate,
        processing_class=tokenizer,
    )
    trainer.train()
    trainer.save_model(str(args.output / "final"))
    tokenizer.save_pretrained(str(args.output / "final"))
    print(f"Adaptateur LoRA sauvegardé dans {args.output / 'final'} "
          f"(fusion : model.merge_and_unload() avant déploiement)")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
