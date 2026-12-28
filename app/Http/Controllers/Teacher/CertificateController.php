<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\CertificateAwardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Students of the teacher's courses who are ready for a certificate. */
class CertificateController extends Controller
{
    public function __construct(private CertificateAwardService $awards) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Teacher/Certificates/Index', [
            'rows' => Inertia::defer(fn () => $this->awards->forCourses(Course::where('teacher_id', $request->user()->id)->pluck('id'))),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'students' => ['required', 'array', 'min:1', 'max:200'],
            'students.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $count = $this->awards->nominate($request->user(), $course, array_map('intval', $data['students']), trim((string) ($data['note'] ?? '')));

        return back()->with('success', "បានស្នើនិស្សិត {$count} នាក់ទៅរដ្ឋបាល។ ({$count} sent to the administration.)");
    }

    public function destroy(Request $request, Course $course, int $student): RedirectResponse
    {
        return $this->awards->withdraw($request->user(), $student, $course)
            ? back()->with('success', 'បានដកសំណើវិញ។ (The nomination was withdrawn.)')
            : back()->with('error', 'សំណើនេះត្រូវបានសម្រេចរួចហើយ។ (This nomination has already been decided.)');
    }
}
