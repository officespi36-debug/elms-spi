<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace deprecated Google gtv-videos-bucket URLs (which now return HTTP 403)
     * with verified HTTP 200 public W3C/MDN MP4 video URLs, and clean any raw Khmer markdown asterisks.
     */
    public function up(): void
    {
        if (!Schema::hasTable('lessons') || !Schema::hasColumn('lessons', 'video_url')) {
            return;
        }

        $verifiedVideos = [
            'https://media.w3.org/2010/05/sintel/trailer.mp4',
            'https://media.w3.org/2010/05/bunny/trailer.mp4',
            'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
        ];

        $hasPreviewUrl = Schema::hasColumn('lessons', 'preview_url');
        $hasVideoProvider = Schema::hasColumn('lessons', 'video_provider');
        $hasContent = Schema::hasColumn('lessons', 'content');

        $brokenLessons = DB::table('lessons')
            ->where(function ($q) {
                $q->whereNull('video_url')
                    ->orWhereRaw("TRIM(video_url) = ''")
                    ->orWhere('video_url', 'like', '%gtv-videos-bucket%');
            })
            ->orderBy('id')
            ->get();

        foreach ($brokenLessons as $idx => $lesson) {
            $type = strtolower(trim((string) ($lesson->type ?? 'video')));
            if ($type === 'reading' || $type === 'quiz' || $type === 'assignment') {
                continue;
            }

            $vid = $verifiedVideos[$idx % count($verifiedVideos)];
            $update = ['video_url' => $vid];

            if ($hasVideoProvider) {
                $update['video_provider'] = 'mp4';
            }
            if ($hasPreviewUrl) {
                $update['preview_url'] = $vid;
            }

            DB::table('lessons')->where('id', $lesson->id)->update($update);
        }

        // Clean raw **ឯកសារ** / **ការពិភាក្សា** markdown that doesn't parse cleanly next to Khmer punctuation
        if ($hasContent) {
            $mdLessons = DB::table('lessons')
                ->where('content', 'like', '%**ឯកសារ**%')
                ->orWhere('content', 'like', '%**ការពិភាក្សា**%')
                ->get(['id', 'content']);

            foreach ($mdLessons as $ml) {
                $cleaned = str_replace(
                    ['**ឯកសារ**', '**ការពិភាក្សា**'],
                    ['«ឯកសារ»', '«ការពិភាក្សា»'],
                    (string) $ml->content
                );
                DB::table('lessons')->where('id', $ml->id)->update(['content' => $cleaned]);
            }
        }
    }

    public function down(): void
    {
        // Data fix migration — intentionally non-destructive on rollback.
    }
};
