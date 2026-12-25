"""Fine-tune a small chat model on approved answers with PyTorch (LoRA), and save the merged model.

python train_lora.py --data ai-training.jsonl --name spi-tutor-1
"""

import argparse
import json
from pathlib import Path

import torch
from datasets import Dataset
from peft import LoraConfig, get_peft_model
from transformers import (
    AutoModelForCausalLM,
    AutoTokenizer,
    DataCollatorForSeq2Seq,
    Trainer,
    TrainingArguments,
)

MINIMUM = 20


def main():
    p = argparse.ArgumentParser()
    p.add_argument("--data", required=True)
    p.add_argument("--name", required=True)
    p.add_argument("--base", default="Qwen/Qwen2.5-1.5B-Instruct")
    p.add_argument("--epochs", type=float, default=3)
    p.add_argument("--rate", type=float, default=2e-4)
    p.add_argument("--batch", type=int, default=2)
    p.add_argument("--max-tokens", type=int, default=1024)
    args = p.parse_args()

    rows = [json.loads(line) for line in Path(args.data).read_text(encoding="utf-8").splitlines() if line.strip()]
    if len(rows) < MINIMUM:
        raise SystemExit(f"{len(rows)} examples found; at least {MINIMUM} are needed.")

    tokenizer = AutoTokenizer.from_pretrained(args.base)
    if tokenizer.pad_token is None:
        tokenizer.pad_token = tokenizer.eos_token

    def encode(row):
        question = tokenizer.apply_chat_template(row["messages"][:-1], tokenize=False, add_generation_prompt=True)
        whole = tokenizer.apply_chat_template(row["messages"], tokenize=False)
        if not whole.startswith(question):
            raise SystemExit("The chat template of this base model is not supported.")
        start = tokenizer(question, add_special_tokens=False)["input_ids"]
        answer = tokenizer(whole[len(question):], add_special_tokens=False)["input_ids"]
        ids = (start + answer)[: args.max_tokens]
        # Only the answer is learned; -100 leaves the question out of the loss.
        labels = ([-100] * len(start) + answer)[: args.max_tokens]
        return {"input_ids": ids, "attention_mask": [1] * len(ids), "labels": labels}

    encoded = [e for e in map(encode, rows) if any(label != -100 for label in e["labels"])]
    parts = Dataset.from_list(encoded).train_test_split(test_size=0.1, seed=7)

    gpu = torch.cuda.is_available()
    half = gpu and torch.cuda.is_bf16_supported()
    model = AutoModelForCausalLM.from_pretrained(args.base, torch_dtype=torch.bfloat16 if half else torch.float32)
    model = get_peft_model(model, LoraConfig(r=16, lora_alpha=32, lora_dropout=0.05, target_modules="all-linear", task_type="CAUSAL_LM"))
    model.print_trainable_parameters()

    output = Path("models") / args.name
    trainer = Trainer(
        model=model,
        args=TrainingArguments(
            output_dir=str(output / "checkpoints"),
            num_train_epochs=args.epochs,
            learning_rate=args.rate,
            per_device_train_batch_size=args.batch,
            gradient_accumulation_steps=max(1, 8 // args.batch),
            bf16=half,
            eval_strategy="epoch",
            save_strategy="no",
            logging_steps=5,
            report_to=[],
            seed=7,
        ),
        train_dataset=parts["train"],
        eval_dataset=parts["test"],
        data_collator=DataCollatorForSeq2Seq(tokenizer, padding=True, label_pad_token_id=-100),
    )
    trained = trainer.train()
    checked = trainer.evaluate()

    merged = output / "merged"
    model.merge_and_unload().save_pretrained(merged)
    tokenizer.save_pretrained(merged)
    (output / "result.json").write_text(json.dumps({
        "name": args.name,
        "base_model": args.base,
        "output": str(merged),
        "examples": len(encoded),
        "train_loss": trained.training_loss,
        "eval_loss": checked["eval_loss"],
        "parameters": {"epochs": args.epochs, "rate": args.rate, "batch": args.batch, "max_tokens": args.max_tokens},
    }, indent=2), encoding="utf-8")
    print(f"Saved {output}. eval_loss {checked['eval_loss']:.4f}")


if __name__ == "__main__":
    main()
