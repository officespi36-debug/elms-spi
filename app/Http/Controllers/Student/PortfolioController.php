<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\LabProject;
use App\Models\PortfolioFile;
use App\Models\PortfolioProject;
use App\Models\SkillAttempt;
use App\Models\User;
use App\Services\PracticeWorkService;
use App\Services\StoredFiles;
use App\Services\StudentAssignmentService;
use App\Services\TeacherInboxService;
use App\Support\LabTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/** The student's projects: write, hand in, read the teacher's review, and the showcase of approved work. */
class PortfolioController extends Controller
{
    private const MAX_PROJECTS = 60;

    public function index(Request $request): Response
    {
        PracticeWorkService::ready();
        $user = $request->user();
        $showcase = PortfolioProject::shown()->with(['files', 'course:id,title,title_kh', 'user:id,name,name_kh'])->orderByDesc('reviewed_at')->limit(120)->get();

        return Inertia::render('Student/Portfolio/Index', [
            'projects' => PortfolioProject::where('user_id', $user->id)->with(['files', 'course:id,title,title_kh'])
                ->orderByDesc('updated_at')->get()->map(fn (PortfolioProject $project) => PracticeWorkService::card($project)),
            'showcase' => $showcase->map(fn (PortfolioProject $project) => PracticeWorkService::card($project) + [
                'mine' => (int) $project->user_id === (int) $user->id,
                'by' => PracticeWorkService::name($project->user),
            ]),
            'other' => $this->otherWork($user),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->editor($request, null);
    }

    public function edit(Request $request, int $project)
    {
        PracticeWorkService::ready();
        $found = $this->own($request)->with(['files', 'course:id,title,title_kh'])->findOrFail($project);

        return $found->editable() ? $this->editor($request, $found) : redirect("/student/portfolio/{$found->id}");
    }

    public function show(Request $request, int $project): Response
    {
        PracticeWorkService::ready();
        $user = $request->user();
        $found = PortfolioProject::with(['files', 'course:id,title,title_kh', 'user:id,name,name_kh'])
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere(fn ($shown) => $shown->shown()))->findOrFail($project);
        $mine = (int) $found->user_id === (int) $user->id;

        return Inertia::render('Student/Portfolio/Show', [
            'project' => PracticeWorkService::whole($found) + ['mine' => $mine, 'by' => PracticeWorkService::name($found->user)],
            // The conversation with the teacher stays between the two of them.
            'reviews' => $mine ? PracticeWorkService::reviews($found) : [],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        PracticeWorkService::ready();
        $data = $this->validated($request);
        abort_if($this->own($request)->count() >= self::MAX_PROJECTS, 422, 'អ្នកមានគម្រោង '.self::MAX_PROJECTS.' រួចហើយ (You have reached the limit of projects).');
        $project = PortfolioProject::create($data + ['user_id' => $request->user()->id]);

        return response()->json(['project' => $this->fresh($project)], 201);
    }

    public function update(Request $request, int $project): JsonResponse
    {
        $found = $this->open($request, $project);
        $found->update($this->validated($request));

        return response()->json(['project' => $this->fresh($found)]);
    }

    public function destroy(Request $request, int $project): JsonResponse
    {
        PracticeWorkService::ready();
        $found = $this->own($request)->with('files')->findOrFail($project);
        DB::transaction(function () use ($found) {
            $found->files->each(fn (PortfolioFile $file) => PracticeWorkService::deleteFile($file));
            $found->delete();
        });
        $this->tell($found);

        return response()->json(['deleted' => true]);
    }

    public function addFile(Request $request, int $project): JsonResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'max:'.StudentAssignmentService::MAX_FILE_KB, 'extensions:'.implode(',', StudentAssignmentService::FILE_TYPES)]],
            [
                'file.max' => 'ឯកសារត្រូវតូចជាង 10 MB (The file must be smaller than 10 MB).',
                'file.uploaded' => 'ឯកសារត្រូវតូចជាង 10 MB (The file must be smaller than 10 MB).',
                'file.extensions' => 'ប្រភេទឯកសារនេះប្រើមិនបានទេ (This type of file cannot be used).',
            ],
        );
        $found = $this->open($request, $project);

        return response()->json(['project' => $this->attach($found, $request->file('file'))], 201);
    }

    /** Adds a copy of work saved in the practice labs. */
    public function addLab(Request $request, int $project): JsonResponse
    {
        $data = $request->validate(['lab_project_id' => ['required', 'integer']]);
        $found = $this->open($request, $project);
        $work = LabProject::where('user_id', $request->user()->id)->findOrFail($data['lab_project_id']);
        $type = ['python' => 'py', 'c' => 'c', 'php' => 'php', 'javascript' => 'js', 'sql' => 'sql'][$work->language] ?? 'txt';
        $path = tempnam(sys_get_temp_dir(), 'lab');
        try {
            // The mark at the start tells Windows programs that Khmer text follows.
            file_put_contents($path, ($type === 'txt' ? "\u{FEFF}" : '').PracticeWorkService::readable($work->language, $work->content));
            $name = trim(preg_replace('/[\/\\\\:*?"<>|%\x00-\x1f]+/u', '-', $work->title)) ?: 'lab';

            return response()->json(['project' => $this->attach($found, new UploadedFile($path, "{$name}.{$type}", 'text/plain', null, true))], 201);
        } finally {
            @unlink($path);
        }
    }

    public function removeFile(Request $request, int $project, int $file): JsonResponse
    {
        $found = $this->open($request, $project);
        PracticeWorkService::deleteFile($found->files()->findOrFail($file));

        return response()->json(['project' => $this->fresh($found)]);
    }

    public function submit(Request $request, int $project): JsonResponse
    {
        $found = $this->open($request, $project);
        $courses = array_column(PracticeWorkService::courses($request->user()), 'id');
        abort_unless(in_array((int) $found->course_id, $courses, true), 422, 'សូមជ្រើសវគ្គសិក្សា ដើម្បីឲ្យគ្រូពិនិត្យ (Choose the course whose teacher will review it).');
        abort_if(mb_strlen(trim((string) $found->description)) < 20, 422, 'សូមពិពណ៌នាគម្រោងយ៉ាងតិច 20 តួអក្សរ (Describe the project in at least 20 characters).');
        abort_unless($found->link_url || $found->files()->exists(), 422, 'សូមភ្ជាប់ឯកសារ ឬតំណយ៉ាងតិចមួយ (Add at least one file or link).');
        $found->update(['status' => PortfolioProject::SUBMITTED, 'submitted_at' => now()]);
        $this->tell($found);

        return response()->json(['project' => $this->fresh($found)]);
    }

    /** Back to a draft: before the teacher answers, or to work on an approved project again. */
    public function reopen(Request $request, int $project): JsonResponse
    {
        PracticeWorkService::ready();
        $found = $this->own($request)->findOrFail($project);
        $changed = PortfolioProject::whereKey($found->id)->where('status', $found->status)->whereIn('status', [PortfolioProject::SUBMITTED, PortfolioProject::APPROVED])
            ->update(['status' => PortfolioProject::DRAFT, 'updated_at' => now()]);
        abort_unless($changed, 422, 'សូមផ្ទុកទំព័រឡើងវិញ (Reload the page and try again).');
        $this->tell($found);

        return response()->json(['project' => $this->fresh($found->refresh())]);
    }

    /** The student decides whether others see the approved project. */
    public function visibility(Request $request, int $project): JsonResponse
    {
        $data = $request->validate(['on_show' => ['required', 'boolean']]);
        PracticeWorkService::ready();
        $found = $this->own($request)->findOrFail($project);
        $found->update($data);

        return response()->json(['project' => $this->fresh($found)]);
    }

    // ---- Helpers

    private function own(Request $request)
    {
        return PortfolioProject::where('user_id', $request->user()->id);
    }

    /** The student's project, when it can still be changed. */
    private function open(Request $request, int $project): PortfolioProject
    {
        PracticeWorkService::ready();
        StoredFiles::ready();
        $found = $this->own($request)->findOrFail($project);
        abort_unless($found->editable(), 422, 'គម្រោងនេះបានដាក់ស្នើរួចហើយ (This project is already handed in).');

        return $found;
    }

    private function attach(PortfolioProject $project, UploadedFile $upload): array
    {
        DB::transaction(function () use ($project, $upload) {
            PortfolioProject::whereKey($project->id)->lockForUpdate()->first();
            abort_if($project->files()->count() >= PortfolioProject::MAX_FILES, 422, 'គម្រោងមួយដាក់បាន '.PortfolioProject::MAX_FILES.' ឯកសារ (A project holds '.PortfolioProject::MAX_FILES.' files).');
            $mime = StoredFiles::imageType($upload) ?? ($upload->getMimeType() === 'application/pdf' ? 'application/pdf' : 'application/octet-stream');
            $file = $project->files()->create(['name' => mb_substr($upload->getClientOriginalName(), 0, 200), 'size' => $upload->getSize(), 'mime' => $mime]);
            StoredFiles::put($file->slot(), $upload, $mime);
            $project->touch();
        });

        return $this->fresh($project);
    }

    private function fresh(PortfolioProject $project): array
    {
        return PracticeWorkService::whole($project->load(['files', 'course:id,title,title_kh']));
    }

    private function tell(PortfolioProject $project): void
    {
        if ($teacher = $project->course_id ? Course::whereKey($project->course_id)->value('teacher_id') : null) {
            TeacherInboxService::forget((int) $teacher);
        }
    }

    private function editor(Request $request, ?PortfolioProject $project): Response
    {
        PracticeWorkService::ready();
        $user = $request->user();

        return Inertia::render('Student/Portfolio/Editor', [
            'project' => $project ? PracticeWorkService::whole($project) : null,
            'reviews' => $project ? PracticeWorkService::reviews($project) : [],
            'courses' => PracticeWorkService::courses($user),
            'labs' => Schema::hasTable('lab_projects') ? LabProject::where('user_id', $user->id)->orderByDesc('updated_at')->limit(100)->get(['id', 'title', 'language', 'tool']) : [],
            'types' => StudentAssignmentService::FILE_TYPES,
            'limits' => ['files' => PortfolioProject::MAX_FILES, 'mb' => StudentAssignmentService::MAX_FILE_KB / 1024],
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'link_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'course_id' => ['nullable', 'integer'],
            'on_show' => ['boolean'],
        ], [
            'title.required' => 'សូមដាក់ចំណងជើងគម្រោង (Give the project a title).',
            'link_url.url' => 'តំណត្រូវចាប់ផ្តើមដោយ https:// (The link must start with https://).',
        ]);
        if (! empty($data['course_id'])) {
            abort_unless(in_array((int) $data['course_id'], array_column(PracticeWorkService::courses($request->user()), 'id'), true), 422, 'សូមជ្រើសវគ្គសិក្សារបស់អ្នក (Choose one of your courses).');
        }

        return $data;
    }

    /** @return array<string, mixed> Work from other pages that also shows what the student can do. */
    private function otherWork(User $user): array
    {
        $courseIds = StudentAssignmentService::courseIds($user)->all();

        return [
            'assignments' => AssignmentSubmission::query()->with(['quiz:id,title,type,course_id', 'course:id,title,title_kh'])
                ->where('user_id', $user->id)->where('status', '!=', 'draft')->whereNotNull('submitted_at')->orderByDesc('submitted_at')->limit(50)->get()
                ->map(fn (AssignmentSubmission $work) => [
                    'id' => $work->id,
                    'title' => $work->title ?: $work->quiz?->title,
                    'course' => PracticeWorkService::course($work->course),
                    'at' => $work->submitted_at?->toIso8601String(),
                    'status' => StudentAssignmentService::state($work),
                    'score' => $work->score !== null ? (float) $work->score : null,
                    'href' => $work->quiz && strtolower((string) $work->quiz->type) === 'assignment' && in_array($work->quiz->course_id, $courseIds) ? "/student/assignments/{$work->quiz_id}" : null,
                ]),
            'labs' => Schema::hasTable('lab_projects')
                ? LabProject::where('user_id', $user->id)->where('in_portfolio', true)->orderByDesc('updated_at')->get(['id', 'title', 'language', 'tool', 'updated_at'])
                    ->map(fn (LabProject $work) => [
                        'id' => $work->id,
                        'title' => $work->title,
                        'tool' => ($tool = LabTools::find($work->tool ?? LabTools::ofLanguage($work->language))) ? ['km' => $tool['km'], 'en' => $tool['en']] : null,
                        'at' => $work->updated_at?->toIso8601String(),
                        'href' => LabTools::workHref($work->tool, $work->language, $work->id),
                    ])
                : [],
            'skills' => Schema::hasTable('skill_attempts')
                ? SkillAttempt::query()->with('exercise:id,title,title_en,slug,is_published')->where('student_id', $user->id)->where('status', 'completed')
                    ->orderByDesc('percent')->orderByDesc('completed_at')->get()
                    ->filter(fn (SkillAttempt $attempt) => $attempt->exercise !== null)->unique('exercise_id')
                    ->map(fn (SkillAttempt $attempt) => [
                        'id' => $attempt->id,
                        'title' => ['km' => $attempt->exercise->title, 'en' => $attempt->exercise->title_en ?: $attempt->exercise->title],
                        'percent' => (int) round((float) $attempt->percent),
                        'at' => $attempt->completed_at?->toIso8601String(),
                        'href' => $attempt->exercise->is_published ? "/student/skill-practice/{$attempt->exercise->slug}" : null,
                    ])->values()
                : [],
        ];
    }
}
