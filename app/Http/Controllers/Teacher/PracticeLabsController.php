<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LabSubmission;
use App\Services\OnboardingService;
use App\Services\PracticeWorkService;
use App\Support\LabExercises;
use App\Support\LabTools;
use App\Support\Programs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The labs of the programs this teacher was given, with the work handed in to the teacher's own courses. */
class PracticeLabsController extends Controller
{
    public function index(Request $request): Response
    {
        PracticeWorkService::ready();
        $teacher = $request->user();
        $programs = $teacher->role === 'teacher' ? OnboardingService::programsOf($teacher) : array_keys(Programs::ALL);
        $work = LabSubmission::whereIn('course_id', Course::where('teacher_id', $teacher->id)->select('id'))->groupBy('tool')
            ->selectRaw("tool, COUNT(*) as sent, SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as waiting, COUNT(DISTINCT user_id) as students")
            ->get()->keyBy('tool');

        return Inertia::render('Teacher/PracticeLabs/Index', [
            'programs' => array_map(Programs::card(...), $programs),
            'labs' => array_values(array_map(fn (array $lab) => [
                'code' => $lab['code'], 'program' => $lab['program'], 'km' => $lab['km'], 'en' => $lab['en'], 'level' => $lab['level'], 'open' => $lab['open'],
                'exercises' => array_map(fn (array $row) => ['title' => $row['title'], 'steps' => $row['steps']], LabExercises::of($lab['code'])),
                'sent' => (int) ($work[$lab['code']]->sent ?? 0),
                'waiting' => (int) ($work[$lab['code']]->waiting ?? 0),
                'students' => (int) ($work[$lab['code']]->students ?? 0),
            ], array_filter(LabTools::all(), fn (array $lab) => in_array($lab['program'], $programs, true)))),
        ]);
    }
}
