<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * GET /student/api/getting-started — what the student has already done, for the "How to use E-LMS" guide.
 * One query: the production database is a long round trip away.
 */
class GettingStartedController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $id = $request->user()->id;

        $done = DB::query()
            ->selectSub(DB::table('enrollments')->join('courses', 'courses.id', '=', 'enrollments.course_id')
                ->where('student_id', $id)->whereIn('enrollments.status', ['active', 'completed'])->where('courses.status', 'published')
                ->selectRaw('count(distinct enrollments.course_id)'), 'courses')
            ->selectSub(DB::table('lesson_progress')->where('user_id', $id)->where('status', 'completed')->selectRaw('count(distinct lesson_id)'), 'lessons')
            ->selectSub(DB::table('quiz_attempts')->where('user_id', $id)->whereNotNull('submitted_at')->selectRaw('count(distinct quiz_id)'), 'quizzes')
            ->selectSub(DB::table('assignment_submissions')->where('user_id', $id)->whereNotIn('status', ['draft', 'returned'])->selectRaw('count(distinct quiz_id)'), 'assignments')
            ->selectSub(DB::table('certificates')->where('student_id', $id)->whereNull('revoked_at')->selectRaw('count(*)'), 'certificates')
            ->first();

        return response()->json(array_map('intval', (array) $done));
    }
}
