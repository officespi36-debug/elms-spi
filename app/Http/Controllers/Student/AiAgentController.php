<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudentAiAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /student/api/ai-agent/ask — the "AI Support" agent in the student top bar.
 *
 * Answers questions about the student's own courses, deadlines, scores, progress and the portal
 * itself straight from the database. Returns handled=false for anything else, and the window then
 * asks the AI tutor (/student/api/ai-tutor/chat) instead.
 */
class AiAgentController extends Controller
{
    public function ask(Request $request, StudentAiAgent $agent): JsonResponse
    {
        $data = $request->validate([
            'message' => 'required|string|max:1000',
            'lang'    => 'nullable|string|in:km,en',
        ]);

        $answer = $agent->answer($request->user(), $data['message'], $data['lang'] ?? 'km');

        if ($answer) {
            return response()->json(['handled' => true] + $answer);
        }

        // Which lesson the question is about, for the AI tutor.
        $about = rescue(fn () => $agent->lessonNamedIn($request->user(), $data['message']));

        return response()->json(['handled' => false, 'context' => $about]);
    }
}
