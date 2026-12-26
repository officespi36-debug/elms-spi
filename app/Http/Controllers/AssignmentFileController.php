<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Services\StoredFiles;
use App\Services\StudentAssignmentService;
use Illuminate\Http\Request;

/** The file a student handed in: for that student, the teacher of the course and administrators. */
class AssignmentFileController extends Controller
{
    public function show(Request $request, AssignmentSubmission $submission)
    {
        $user = $request->user();
        $course = $submission->quiz?->course ?? $submission->course;
        $staff = $user->role === 'admin' || ($user->role === 'teacher' && (int) $course?->teacher_id === (int) $user->id);
        // A draft is the student's own until they hand it in.
        abort_unless((int) $submission->user_id === (int) $user->id || ($staff && $submission->status !== 'draft'), 404);

        return StoredFiles::stream(StudentAssignmentService::slot($submission), $submission->file_name ?: 'file', ! $request->boolean('download'));
    }
}
