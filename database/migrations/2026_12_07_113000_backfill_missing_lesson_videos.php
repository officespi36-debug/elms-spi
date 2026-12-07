<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill lessons that have missing/empty video_url so every video lesson
     * has a playable video source in the Student Lesson Player.
     */
    public function up(): void
    {
        if (!Schema::hasTable('lessons') || !Schema::hasColumn('lessons', 'video_url')) {
            return;
        }

        $sampleVideos = [
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4',
            'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4',
        ];

        $hasCourseVideos = Schema::hasTable('course_videos');
        $hasVideoProvider = Schema::hasColumn('lessons', 'video_provider');
        $hasPreviewUrl = Schema::hasColumn('lessons', 'preview_url');
        $hasSummary = Schema::hasColumn('lessons', 'summary');
        $hasObjectives = Schema::hasColumn('lessons', 'objectives');
        $hasContent = Schema::hasColumn('lessons', 'content');

        $courseVideosByLesson = [];
        if ($hasCourseVideos) {
            $cvRows = DB::table('course_videos')
                ->whereNotNull('lesson_id')
                ->orderBy('id')
                ->get(['lesson_id', 'cloudinary_url', 'video_path']);

            foreach ($cvRows as $cv) {
                $url = trim((string) ($cv->cloudinary_url ?? ''));
                if ($url === '' && !empty($cv->video_path)) {
                    $vp = trim((string) $cv->video_path);
                    $url = (str_starts_with($vp, 'http://') || str_starts_with($vp, 'https://') || str_starts_with($vp, '/'))
                        ? $vp
                        : '/storage/' . ltrim($vp, '/');
                }
                if ($url !== '' && !isset($courseVideosByLesson[$cv->lesson_id])) {
                    $courseVideosByLesson[$cv->lesson_id] = $url;
                }
            }
        }

        $emptyLessons = DB::table('lessons')
            ->where(function ($q) {
                $q->whereNull('video_url')->orWhereRaw("TRIM(video_url) = ''");
            })
            ->orderBy('id')
            ->get();

        foreach ($emptyLessons as $idx => $lesson) {
            $type = strtolower(trim((string) ($lesson->type ?? 'video')));
            if ($type === 'reading' || $type === 'quiz' || $type === 'assignment') {
                continue;
            }

            $videoUrl = $courseVideosByLesson[$lesson->id] ?? $sampleVideos[$idx % count($sampleVideos)];
            $update = [
                'video_url' => $videoUrl,
            ];

            if ($hasVideoProvider && empty($lesson->video_provider)) {
                $update['video_provider'] = (str_contains($videoUrl, 'youtube') || str_contains($videoUrl, 'youtu.be'))
                    ? 'youtube'
                    : (str_contains($videoUrl, 'vimeo.com') ? 'vimeo' : 'mp4');
            }

            if ($hasPreviewUrl && empty($lesson->preview_url)) {
                $update['preview_url'] = $videoUrl;
            }

            if ($hasSummary && empty($lesson->summary)) {
                $update['summary'] = "ស្វែងយល់អំពីខ្លឹមសារសំខាន់ៗនៃមេរៀន {$lesson->title} ការអនុវត្តជាក់ស្តែង និងគោលការណ៍គ្រឹះក្នុងការសិក្សា។";
            }

            if ($hasObjectives && empty($lesson->objectives)) {
                $update['objectives'] = json_encode([
                    "យល់ដឹងពីគោលគំនិតស្នូល និងមូលដ្ឋានគ្រឹះនៃមេរៀន {$lesson->title}",
                    "អនុវត្តផ្ទាល់ជាមួយឧទាហរណ៍ និងឯកសារណែនាំជាជំហានៗ",
                    "ត្រៀមខ្លួនសម្រាប់មេរៀនបន្ទាប់ និងការវាយតម្លៃសមត្ថភាព",
                ], JSON_UNESCAPED_UNICODE);
            }

            if ($hasContent && empty($lesson->content)) {
                $update['content'] = "## {$lesson->title}\n\nសូមទស្សនាវីដេអូបង្រៀនខាងលើឱ្យបានចប់សព្វគ្រប់ និងអនុវត្តតាមការណែនាំរបស់សាស្ត្រាចារ្យ។\n\n### គោលបំណងសំខាន់\n- យល់ដឹងពីទ្រឹស្តី និងគោលការណ៍គ្រឹះ\n- អនុវត្តលំហាត់គំរូ និងករណីសិក្សាជាក់ស្តែង\n- ទាញយកឯកសារជំនួយក្នុងផ្ទាំង **ឯកសារ** ឬសួរសំណួរនៅក្នុងផ្ទាំង **ការពិភាក្សា**។";
            }

            DB::table('lessons')->where('id', $lesson->id)->update($update);
        }
    }

    public function down(): void
    {
        // Data backfill migration — intentionally non-destructive on rollback.
    }
};
