<?php

namespace App\Console\Commands;

use App\Services\AiTutorChatService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** The examples and results of fine-tuning the local model. Nothing is used before a person approves it. */
class AiTrainingCommand extends Command
{
    protected $signature = 'ai:training
        {action : collect, list, approve, reject, export or record}
        {target? : ids (approve, reject) such as 1,2,5; or a file (export, record)}';

    protected $description = 'Collect, review and export training examples, and record a finished training run';

    public function handle(AiTutorChatService $chat): int
    {
        return match ($this->argument('action')) {
            'collect' => $this->collect($chat),
            'list' => $this->list(),
            'approve' => $this->review('approved'),
            'reject' => $this->review('rejected'),
            'export' => $this->export(),
            'record' => $this->record(),
            default => $this->fail('Unknown action.'),
        };
    }

    /** Answers that students marked as helpful, with the question before them. */
    private function collect(AiTutorChatService $chat): int
    {
        $added = 0;
        $answers = DB::table('ai_messages as a')
            ->join('ai_feedback as f', 'f.message_id', '=', 'a.id')
            ->where('a.role', 'assistant')->where('f.rating', 'up')
            ->whereNotIn('a.id', DB::table('ai_training_examples')->whereNotNull('ai_message_id')->select('ai_message_id'))
            ->distinct()->get(['a.id', 'a.conversation_id', 'a.body']);

        foreach ($answers as $answer) {
            $question = DB::table('ai_messages')->where('conversation_id', $answer->conversation_id)
                ->where('role', 'user')->where('id', '<', $answer->id)->orderByDesc('id')->value('body');
            if ($question) {
                $added += DB::table('ai_training_examples')->insertOrIgnore([
                    'ai_message_id' => $answer->id,
                    'prompt' => $chat->scrubPii($question),
                    'completion' => $chat->scrubPii($answer->body),
                    'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        $this->info("New examples waiting for review: {$added}.");

        return self::SUCCESS;
    }

    private function list(): int
    {
        foreach (DB::table('ai_training_examples')->where('status', 'pending')->orderBy('id')->limit(20)->get() as $example) {
            $this->line("#{$example->id}\nQ: {$example->prompt}\nA: {$example->completion}\n");
        }

        return self::SUCCESS;
    }

    private function review(string $status): int
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $this->argument('target'))));
        $changed = DB::table('ai_training_examples')->whereIn('id', $ids)->update(['status' => $status, 'updated_at' => now()]);
        $this->info("Examples {$status}: {$changed}.");

        return $changed ? self::SUCCESS : self::FAILURE;
    }

    private function export(): int
    {
        $file = $this->argument('target') ?: storage_path('app/private/ai-training.jsonl');
        $out = @fopen($file, 'w') ?: $this->fail("Cannot write {$file}.");
        $count = 0;
        foreach (DB::table('ai_training_examples')->where('status', 'approved')->orderBy('id')->lazy() as $example) {
            fwrite($out, json_encode(['messages' => [
                ['role' => 'user', 'content' => $example->prompt],
                ['role' => 'assistant', 'content' => $example->completion],
            ]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
            $count++;
        }
        fclose($out);
        $this->info("Examples written to {$file}: {$count}.");

        return self::SUCCESS;
    }

    /** Reads the result.json that local-ai/train_lora.py leaves beside the model. */
    private function record(): int
    {
        $result = json_decode((string) @file_get_contents((string) $this->argument('target')), true);
        if (! is_array($result) || empty($result['name']) || empty($result['base_model'])) {
            $this->fail('Give the result.json written by train_lora.py.');
        }

        DB::transaction(function () use ($result) {
            DB::table('ai_model_versions')->updateOrInsert(['name' => $result['name']], [
                'base_model' => $result['base_model'], 'file_path' => $result['output'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('ai_training_runs')->insert([
                'model_version_id' => DB::table('ai_model_versions')->where('name', $result['name'])->value('id'),
                'example_count' => (int) ($result['examples'] ?? 0),
                'train_loss' => $result['train_loss'] ?? null, 'eval_loss' => $result['eval_loss'] ?? null,
                'parameters' => json_encode($result['parameters'] ?? []),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        $this->info("Recorded {$result['name']}.");

        return self::SUCCESS;
    }
}
