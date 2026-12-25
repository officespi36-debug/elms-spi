<?php

namespace App\Console\Commands;

use App\Services\LocalAiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Cuts published lessons into passages and gives them to the knowledge service. Only changes are sent. */
class AiKnowledgeSyncCommand extends Command
{
    protected $signature = 'ai:knowledge-sync {--all : Send every passage again, for a new or lost index}';

    protected $description = 'Update the local AI knowledge index from the lessons';

    private const PASSAGE_CHARS = 900;

    public function handle(LocalAiService $ai): int
    {
        if (! $ai->knowledgeEnabled()) {
            $this->error('LOCAL_AI_KNOWLEDGE_URL is not set.');

            return self::FAILURE;
        }

        $current = [];
        $sent = 0;
        // Some lessons carry their course only through the module.
        $lessons = DB::table('lessons as l')
            ->leftJoin('modules as m', 'm.id', '=', 'l.module_id')
            ->join('courses as c', 'c.id', '=', DB::raw('COALESCE(l.course_id, m.course_id)'))
            ->where('c.status', 'published')
            ->select(['l.id', 'l.title', 'l.summary', 'l.content', 'c.id as course_id'])
            ->orderBy('l.id');

        foreach ($lessons->lazy(200) as $lesson) {
            $text = $this->plain("{$lesson->summary}\n\n{$lesson->content}");
            if ($text === '') {
                continue;
            }
            $current[] = $lesson->id;
            $checksum = hash('sha256', "{$lesson->course_id}\n{$lesson->title}\n{$text}");
            $document = DB::table('ai_knowledge_documents')->where('lesson_id', $lesson->id)->first();
            if (! $this->option('all') && $document?->checksum === $checksum && $document->indexed_at) {
                continue;
            }

            $this->index($ai, $lesson, $text, $checksum, $document?->id);
            $sent++;
        }

        $gone = DB::table('ai_knowledge_documents')->whereNotIn('lesson_id', $current)->pluck('id');
        foreach ($gone as $id) {
            $this->remove($ai, $id);
            DB::table('ai_knowledge_documents')->where('id', $id)->delete();
        }

        $this->info("Lessons indexed: {$sent}. Removed: {$gone->count()}. Total: ".count($current).'.');

        return self::SUCCESS;
    }

    private function index(LocalAiService $ai, object $lesson, string $text, string $checksum, ?int $documentId): void
    {
        if ($documentId) {
            $this->remove($ai, $documentId);
        }

        // indexed_at stays empty until the service has everything, so an interrupted run is repeated.
        $chunks = DB::transaction(function () use ($lesson, $text, $checksum) {
            DB::table('ai_knowledge_documents')->updateOrInsert(['lesson_id' => $lesson->id], [
                'course_id' => $lesson->course_id, 'title' => $lesson->title, 'checksum' => $checksum,
                'indexed_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $id = DB::table('ai_knowledge_documents')->where('lesson_id', $lesson->id)->value('id');
            DB::table('ai_knowledge_chunks')->where('document_id', $id)->delete();

            return array_map(fn (string $content, int $position) => [
                'id' => DB::table('ai_knowledge_chunks')->insertGetId([
                    'document_id' => $id, 'position' => $position, 'content' => $content,
                    'created_at' => now(), 'updated_at' => now(),
                ]),
                'course_id' => $lesson->course_id,
                'text' => "{$lesson->title}\n{$content}",
            ], $passages = $this->passages($text), array_keys($passages));
        });

        foreach (array_chunk($chunks, 64) as $batch) {
            $ai->client('knowledge_url', 120)->post('/index', ['chunks' => $batch])->throw();
        }
        DB::table('ai_knowledge_documents')->where('lesson_id', $lesson->id)->update(['indexed_at' => now()]);
    }

    private function remove(LocalAiService $ai, int $documentId): void
    {
        $ids = DB::table('ai_knowledge_chunks')->where('document_id', $documentId)->pluck('id')->all();
        if ($ids) {
            $ai->client('knowledge_url', 30)->post('/remove', ['ids' => $ids])->throw();
        }
    }

    private function plain(string $html): string
    {
        $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#is', '', preg_replace('#</(p|div|li|h\d|tr)>|<br\s*/?>#i', "\n", $html)));

        return trim(preg_replace(['/[ \t\x{00A0}]+/u', '/\s*\n\s*/u'], [' ', "\n"], html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));
    }

    /**
     * Whole paragraphs together up to the limit. Khmer has no spaces between words, so a longer
     * paragraph is cut at ។ or a full stop, and by length only when there is none.
     *
     * @return list<string>
     */
    private function passages(string $text): array
    {
        $pieces = [];
        foreach (explode("\n", $text) as $paragraph) {
            foreach (mb_strlen($paragraph) > self::PASSAGE_CHARS ? preg_split('/(?<=[។.!?])\s*/u', $paragraph, -1, PREG_SPLIT_NO_EMPTY) : [$paragraph] as $sentence) {
                array_push($pieces, ...mb_str_split($sentence, self::PASSAGE_CHARS));
            }
        }

        $passages = [''];
        foreach ($pieces as $piece) {
            $last = array_key_last($passages);
            if ($passages[$last] !== '' && mb_strlen($passages[$last]) + mb_strlen($piece) >= self::PASSAGE_CHARS) {
                $passages[] = $piece;
            } else {
                $passages[$last] = ltrim($passages[$last]."\n".$piece);
            }
        }

        return $passages;
    }
}
