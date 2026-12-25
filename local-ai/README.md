# Local AI for SPILMS

The institute's own AI, without sending questions to an outside company. It is optional: while the addresses
below are empty, the site keeps using Gemini, OpenAI or Cloudflare.

| Part | Technology | Address |
|---|---|---|
| Answers | llama.cpp `llama-server` with a GGUF model | `LOCAL_AI_CHAT_URL` |
| Lesson search | `app.py`: embedding model + FAISS | `LOCAL_AI_KNOWLEDGE_URL` |
| Fine-tuning | `train_lora.py`: PyTorch + LoRA | run by hand |

It needs a machine of its own (about 8 GB of memory for a small model). The current Render web service is not
large enough. The site must be able to reach that machine; use HTTPS or a private network, and set a key.

## Start

1. Knowledge search:

   ```
   cd local-ai
   python -m venv .venv
   .venv/Scripts/pip install -r requirements.txt      # Linux: .venv/bin/pip
   .venv/Scripts/uvicorn app:create_app --factory --host 127.0.0.1 --port 8090
   ```

2. Language model, with `llama-server` from https://github.com/ggml-org/llama.cpp and a GGUF file:

   ```
   llama-server -m model.gguf --host 127.0.0.1 --port 8081 -c 8192 --api-key YOUR_KEY
   ```

3. In the site's `.env` (use the same key as `LOCAL_AI_KEY` for the knowledge service):

   ```
   LOCAL_AI_CHAT_URL=http://127.0.0.1:8081
   LOCAL_AI_KNOWLEDGE_URL=http://127.0.0.1:8090
   LOCAL_AI_KEY=YOUR_KEY
   ```

4. `php artisan migrate`, then `php artisan ai:knowledge-sync`. Run the sync again after lessons change;
   only changed lessons are sent. Use `--all` for a new or deleted index.

Students only get passages from courses they are enrolled in.

## Fine-tune

```
php artisan ai:training collect            # answers students marked as helpful, personal details removed
php artisan ai:training list               # read them
php artisan ai:training approve 1,2,5      # or reject
php artisan ai:training export examples.jsonl
python train_lora.py --data examples.jsonl --name spi-tutor-1
php artisan ai:training record models/spi-tutor-1/result.json
```

Then convert `models/spi-tutor-1/merged` with llama.cpp's `convert_hf_to_gguf.py` and start `llama-server`
with the new file. Compare its answers with the old model before students use it.

## Tests

`python -m pytest` in this folder (needs `pytest` and `httpx`).
