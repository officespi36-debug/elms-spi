<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AiGeneratedContent;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\LabIntegration;
use App\Models\Lesson;
use App\Services\AIContentService;
use App\Services\CourseContentService;
use App\Services\StoredFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ContentController extends Controller
{
    public function __construct(protected AIContentService $aiService, private CourseContentService $content)
    {
    }

    public function index(Request $request, ?Course $course = null): \Inertia\Response
    {
        $courses = Course::where('teacher_id', $request->user()->id)
            ->with(['modules:id,course_id,title,order', 'modules.lessons:id,module_id,course_id,title,order'])
            ->orderBy('title')
            ->get(['id', 'title', 'title_kh', 'code', 'status']);
        $courseIds = $courses->pluck('id');

        $wanted = $course?->id ?? $request->integer('course_id');
        $selected = $courses->firstWhere('id', $wanted) ?? $courses->first();

        return Inertia::render('Teacher/Content/Index', [
            'tab' => $request->query('tab', $request->route('tab', 'modules')),
            'courses' => $courses,
            'content' => $selected ? $this->content->forEditor($selected) : null,
            'aiContents' => AiGeneratedContent::whereIn('course_id', $courseIds)->with(['course:id,title', 'lesson:id,title'])->latest()->get(),
            'labIntegrations' => LabIntegration::whereIn('course_id', $courseIds)->with(['course:id,title', 'lesson:id,title'])->latest()->get(),
        ]);
    }

    public static function fileRules(): array
    {
        return [
            'files' => 'nullable|array|max:' . CourseContentService::MAX_FILES,
            'files.*' => ['file', 'max:' . CourseContentService::MAX_FILE_KB, 'extensions:' . implode(',', CourseContentService::FILE_TYPES)],
        ];
    }

    public static function fileMessages(): array
    {
        return [
            'files.max' => 'ដាក់បានម្ដង ៣ ឯកសារ។ (At most 3 files at a time.)',
            'files.*.max' => 'ឯកសារនីមួយៗត្រូវតូចជាង 20 MB។ (Each file must be under 20 MB.)',
            'files.*.uploaded' => 'ឯកសារនីមួយៗត្រូវតូចជាង 20 MB។ (Each file must be under 20 MB.)',
            'files.*.extensions' => 'ប្រភេទឯកសារនេះប្រើមិនបានទេ។ (This type of file cannot be used.)',
        ];
    }

    /** Files for the whole course; files of one lesson come with the lesson. */
    public function storeMaterial(Request $request, Course $course)
    {
        $request->validate(['files' => 'required|array|max:' . CourseContentService::MAX_FILES] + self::fileRules(), self::fileMessages());
        $this->content->addFiles($course, null, $request->file('files'));
        $this->content->changed($course);

        return back()->with('success', 'បានដាក់ឯកសារ។');
    }

    /** The teacher opens a file of their own course; students go through StudentContentApiController. */
    public function openMaterial(CourseMaterial $material)
    {
        $slot = CourseContentService::slot($material->file_path);
        if ($slot) {
            return StoredFiles::stream($slot, $material->file_name ?: $material->title, true);
        }
        $path = (string) ($material->file_path ?: $material->file_url);
        if (preg_match('#^https?://#', $path)) {
            return redirect()->away($path);
        }
        $name = $material->file_name ?: basename($path);
        $stored = ltrim(preg_replace('#^/?storage/#', '', $path), '/');
        if ($stored !== '' && Storage::disk('public')->exists($stored)) {
            return Storage::disk('public')->download($stored, $name);
        }
        // Files that come with the site itself.
        $public = realpath(public_path(ltrim($path, '/')));
        abort_unless($public && is_file($public) && str_starts_with($public, realpath(public_path('files')) . DIRECTORY_SEPARATOR), 404);

        return response()->download($public, $name);
    }

    public function destroyMaterial(CourseMaterial $material)
    {
        $this->content->removeFiles(collect([$material]));
        $this->content->changed((int) $material->course_id);

        return back()->with('success', 'បានលុបឯកសារ។');
    }

    // ─────────────────────────────────────────────────────────────
    // 6️⃣ AI-ASSISTED CONTENT 🤖 (Quiz, Summary, Flashcards Generation)
    // ─────────────────────────────────────────────────────────────
    public function aiGenerateQuizContent(Request $request, Course $course)
    {
        $validated = $request->validate([
            'lesson_id' => 'nullable|exists:lessons,id',
            'topic' => 'nullable|string',
            'num_questions' => 'nullable|integer|min:1|max:20',
        ]);

        $lesson = !empty($validated['lesson_id']) ? Lesson::find($validated['lesson_id']) : null;
        $numQuestions = (int) ($validated['num_questions'] ?? 4);

        $quizQuestions = $this->aiService->generateQuiz($course, $lesson, $validated['topic'] ?? null, $numQuestions);

        $title = "AI Generated Quiz: " . ($lesson ? $lesson->title : ($validated['topic'] ?? $course->title));

        $aiContent = AiGeneratedContent::create([
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'type' => 'quiz',
            'title' => $title,
            'content_json' => [
                'questions' => $quizQuestions,
                'topic' => $validated['topic'] ?? ($lesson?->title ?? $course->title),
                'generated_at' => now()->toIso8601String(),
                'model' => config('services.cloudflare.default_model', '@cf/meta/llama-3.1-8b-instruct'),
                'provider' => 'Cloudflare Workers AI (AI Gateway)',
            ],
            'status' => 'draft', // Teacher must approve before students see it
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'ai_content' => $aiContent,
                'message' => 'AI MCQ Quiz generated in Draft mode. Review and Approve to publish.'
            ]);
        }

        return back()->with('success', 'AI MCQ Quiz generated as Draft for Teacher review.');
    }

    public function aiSummarizeContent(Request $request, Course $course)
    {
        $validated = $request->validate([
            'lesson_id' => 'nullable|exists:lessons,id',
            'text_content' => 'nullable|string',
        ]);

        $lesson = !empty($validated['lesson_id']) ? Lesson::find($validated['lesson_id']) : null;
        $summary = $this->aiService->generateSummary($course, $lesson, $validated['text_content'] ?? null);

        $title = "AI Summary: " . ($lesson ? $lesson->title : $course->title);

        $aiContent = AiGeneratedContent::create([
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'type' => 'summary',
            'title' => $title,
            'content_json' => $summary,
            'status' => 'draft',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'ai_content' => $aiContent,
                'message' => 'AI Lesson Summary created in Draft mode.'
            ]);
        }

        return back()->with('success', 'AI Lesson Summary generated for Teacher review.');
    }

    public function aiFlashcardsContent(Request $request, Course $course)
    {
        $validated = $request->validate([
            'lesson_id' => 'nullable|exists:lessons,id',
            'context_text' => 'nullable|string',
        ]);

        $lesson = !empty($validated['lesson_id']) ? Lesson::find($validated['lesson_id']) : null;
        $flashcards = $this->aiService->generateFlashcards($course, $lesson, $validated['context_text'] ?? null);

        $title = "AI Key Term Flashcards: " . ($lesson ? $lesson->title : $course->title);

        $aiContent = AiGeneratedContent::create([
            'course_id' => $course->id,
            'lesson_id' => $lesson?->id,
            'type' => 'flashcards',
            'title' => $title,
            'content_json' => [
                'cards' => $flashcards,
                'count' => count($flashcards),
            ],
            'status' => 'draft',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'ai_content' => $aiContent,
                'message' => 'AI Flashcards generated in Draft mode.'
            ]);
        }

        return back()->with('success', 'AI Flashcards generated for Teacher review.');
    }

    public function approveAiContent(AiGeneratedContent $aiContent)
    {
        $aiContent->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return back()->with('success', 'AI Generated Content Approved! It is now published and available to students.');
    }

    public function destroyAiContent(AiGeneratedContent $aiContent)
    {
        $aiContent->delete();
        return back()->with('success', 'AI draft removed successfully');
    }

    // ─────────────────────────────────────────────────────────────
    // 7️⃣ PRACTICE LAB 💻 (Network Simulator, Code Sandbox, VM)
    // ─────────────────────────────────────────────────────────────
    public function storeLabIntegration(Request $request, Course $course, Lesson $lesson)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'lab_type' => 'required|in:network_simulator,code_sandbox,virtual_machine',
            'config_json' => 'nullable|array',
            'provider_url' => 'nullable|string',
            'initial_code' => 'nullable|string',
            'programming_language' => 'nullable|string',
        ]);

        $config = $validated['config_json'] ?? [];
        if (!empty($validated['programming_language']) || !empty($validated['initial_code'])) {
            $config['language'] = $validated['programming_language'] ?? 'c';
            $config['initial_code'] = $validated['initial_code'] ?? "#include <stdio.h>\n\nint main() {\n    printf(\"Hello E-LMS!\\n\");\n    return 0;\n}";
        }

        $providerUrl = $validated['provider_url'];
        if (empty($providerUrl)) {
            $providerUrl = match ($validated['lab_type']) {
                'network_simulator' => 'https://lab.saintpaul.edu.kh/network-sim/session-' . Str::random(8),
                'code_sandbox' => 'https://sandbox.elms.saintpaul.edu.kh/ide/' . ($config['language'] ?? 'c'),
                'virtual_machine' => 'https://vmlab.saintpaul.edu.kh/terminal/' . Str::random(8),
            };
        }

        $lab = LabIntegration::create([
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'title' => $validated['title'],
            'lab_type' => $validated['lab_type'],
            'config_json' => $config,
            'provider_url' => $providerUrl,
            'status' => 'active',
        ]);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'success', 'lab' => $lab]);
        }

        return back()->with('success', 'Practice Lab successfully attached to lesson!');
    }

    public function destroyLabIntegration(LabIntegration $lab)
    {
        $lab->delete();
        return back()->with('success', 'Practice Lab connection removed');
    }

    public function generateAiSummary(Request $request, $lessonId)
    {
        $lesson = Lesson::findOrFail($lessonId);
        $summary = $this->aiService->generateSummary($lesson->course, $lesson);
        $lesson->update(['ai_summary' => $summary['overview']]);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'lesson_id' => $lesson->id,
                'ai_summary' => $summary['overview']
            ]);
        }

        return back()->with('success', 'AI Summary generated successfully');
    }

    /**
     * Generic AI request endpoint: POST /teacher/courses/{course}/ai-content
     */
    public function storeAiContent(Request $request, $course)
    {
        $courseModel = $course instanceof Course ? $course : Course::findOrFail($course);
        $type = $request->input('type', 'quiz');
        if ($type === 'summary') {
            return $this->aiSummarizeContent($request, $courseModel);
        } elseif ($type === 'flashcards' || $type === 'flashcard') {
            return $this->aiFlashcardsContent($request, $courseModel);
        }
        return $this->aiGenerateQuizContent($request, $courseModel);
    }
}
