<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthLog;
use App\Models\Course;
use App\Models\Major;
use App\Models\OnboardingProfile;
use App\Models\TeacherProgram;
use App\Models\User;
use App\Services\OnboardingService;
use App\Support\InstitutionSetup;
use App\Support\LabTools;
use App\Support\OnboardingQuestions;
use App\Support\Programs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The five programs: what the school uses, who teaches them, and the first questions of each role. */
class ProgramController extends Controller
{
    public function index(): Response
    {
        OnboardingService::ready();
        $setup = InstitutionSetup::get();
        $programOf = Major::get(['id', 'code', 'name'])->mapWithKeys(fn (Major $major) => [$major->id => Programs::ofMajor($major)]);
        $count = fn ($rows) => $rows->groupBy(fn ($row) => $programOf[$row->major_id] ?? '')->map(fn ($group) => (int) $group->sum('total'));
        $students = $count(User::where('role', 'student')->groupBy('major_id')->selectRaw('major_id, COUNT(*) as total')->get());
        $courses = $count(Course::where('status', 'published')->groupBy('major_id')->selectRaw('major_id, COUNT(*) as total')->get());
        $labs = collect(LabTools::all())->groupBy('program');
        $given = TeacherProgram::get(['user_id', 'program'])->groupBy('user_id')->map(fn ($rows) => $rows->pluck('program'));
        $taught = Course::whereNotNull('teacher_id')->distinct()->get(['teacher_id', 'major_id'])->groupBy('teacher_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => $programOf[$row->major_id] ?? null)->filter()->unique()->values());
        $teachers = User::where('role', 'teacher')->orderBy('name')->get(['id', 'name', 'name_kh', 'email'])->map(fn (User $teacher) => [
            'id' => $teacher->id, 'km' => $teacher->name_kh ?: $teacher->name, 'en' => $teacher->name, 'email' => $teacher->email,
            // Until the office chooses, the programs of the teacher's own courses count.
            'programs' => $given[$teacher->id] ?? $taught[$teacher->id] ?? [], 'given' => isset($given[$teacher->id]),
        ]);
        $answered = OnboardingProfile::whereNotNull('completed_at')->groupBy('role')->selectRaw('role, COUNT(*) as total')->pluck('total', 'role');

        return Inertia::render('Admin/Programs/Index', [
            'programs' => array_map(fn (string $key) => Programs::card($key) + [
                'on' => in_array($key, $setup['programs'], true),
                'labs' => $labs[$key]->count(),
                'open' => $labs[$key]->where('open', true)->count(),
                'students' => $students[$key] ?? 0,
                'courses' => $courses[$key] ?? 0,
                'teachers' => $teachers->filter(fn (array $row) => collect($row['programs'])->contains($key))->count(),
            ], array_keys(Programs::ALL)),
            'features' => $setup['features'],
            'setupDone' => $setup['done'],
            'withoutProgram' => $students[''] ?? 0,
            'teachers' => $teachers,
            'questions' => collect(OnboardingQuestions::roles())->mapWithKeys(fn (string $role) => [$role => array_values(OnboardingQuestions::all($role))]),
            'answered' => ['student' => (int) ($answered['student'] ?? 0), 'teacher' => (int) ($answered['teacher'] ?? 0)],
        ]);
    }

    public function setup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'programs' => ['required', 'array', 'min:1'],
            'programs.*' => ['distinct', Rule::in(array_keys(Programs::ALL))],
            'features' => ['present', 'array'],
            'features.*' => ['distinct', Rule::in(InstitutionSetup::FEATURES)],
        ], ['programs.*' => 'សូមទុកយ៉ាងតិចជំនាញមួយ។ (Keep at least one program.)']);
        InstitutionSetup::save($data + ['goals' => InstitutionSetup::get()['goals']]);
        $this->log($request, 'Programs: '.implode(', ', $data['programs']).' | Features: '.(implode(', ', $data['features']) ?: 'none'));

        return back()->with('success', 'បានរក្សាទុក។ (Saved.)');
    }

    public function teacher(Request $request, User $teacher): RedirectResponse
    {
        abort_unless($teacher->role === 'teacher', 404);
        $data = $request->validate(['programs' => ['present', 'array'], 'programs.*' => ['distinct', Rule::in(array_keys(Programs::ALL))]]);
        OnboardingService::assign($teacher, $data['programs'], $request->user());
        $this->log($request, "Programs of {$teacher->email}: ".(implode(', ', $data['programs']) ?: 'from own courses'));

        return back()->with('success', 'បានរក្សាទុក។ (Saved.)');
    }

    public function question(Request $request, string $role, string $key): RedirectResponse
    {
        $question = OnboardingQuestions::all($role)[$key] ?? abort(404);
        $options = array_column($question['options'], 'key');
        $data = $request->validate([
            'km' => ['required', 'string', 'max:120'],
            'en' => ['required', 'string', 'max:120'],
            'hidden' => ['present', 'array'],
            'hidden.*' => ['distinct', Rule::in($options)],
        ], ['km.*' => 'សូមសរសេរសំណួរ មិនលើស 120 តួ។ (Write the question, at most 120 characters.)', 'en.*' => 'សូមសរសេរសំណួរ មិនលើស 120 តួ។ (Write the question, at most 120 characters.)']);
        if ($options && count($options) - count($data['hidden']) < OnboardingQuestions::LEAST_OPTIONS) {
            throw ValidationException::withMessages(['hidden' => 'សូមទុកយ៉ាងតិចចម្លើយពីរ។ (Keep at least two answers.)']);
        }
        OnboardingQuestions::change($role, $key, trim($data['km']), trim($data['en']), $data['hidden']);
        $this->log($request, "First question: {$role}.{$key}");

        return back()->with('success', 'បានរក្សាទុក។ (Saved.)');
    }

    private function log(Request $request, string $what): void
    {
        AuthLog::create([
            'user_id' => $request->user()->id, 'email' => $request->user()->email, 'ip_address' => $request->ip(),
            'status' => 'audit', 'device' => 'Programs', 'browser' => mb_substr($what, 0, 250),
        ]);
    }
}
