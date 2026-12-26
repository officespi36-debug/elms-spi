<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\QuizSittingService;
use App\Services\TeacherQuizService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The questions of a quiz. Once a student has taken it, questions can be corrected but not added or removed. */
class QuestionController extends Controller
{
    private const MAX_OPTIONS = 8;

    public function index(Quiz $quiz)
    {
        return response()->json(['questions' => TeacherQuizService::questions($quiz->id), 'taken' => QuizController::isTaken($quiz)]);
    }

    public function store(Request $request, Quiz $quiz)
    {
        abort_if($quiz->type === 'assignment', 404);
        if ($refused = $this->taken($quiz)) {
            return $refused;
        }
        $question = $quiz->questions()->create($this->validated($request->all()));
        QuizSittingService::forgetCourse($quiz->course_id);

        return response()->json(['question' => TeacherQuizService::question($question)], 201);
    }

    /** Several at once: chosen from the teacher's other quizzes, or suggested by the AI and checked by the teacher. */
    public function storeMany(Request $request, Quiz $quiz)
    {
        abort_if($quiz->type === 'assignment', 404);
        if ($refused = $this->taken($quiz)) {
            return $refused;
        }
        $data = $request->validate(['from' => 'nullable|array|max:100', 'from.*' => 'integer', 'questions' => 'nullable|array|max:20', 'questions.*' => 'array']);
        $rows = collect($data['questions'] ?? [])->map(fn ($row) => $this->validated($row));
        $own = Question::whereIn('id', $data['from'] ?? [])
            ->whereIn('quiz_id', Quiz::whereIn('course_id', Course::where('teacher_id', $request->user()->id)->pluck('id'))->pluck('id'))->orderBy('id')->get();
        DB::transaction(function () use ($quiz, $rows, $own) {
            $rows->each(fn ($row) => $quiz->questions()->create($row));
            $own->each(fn ($question) => $quiz->questions()->save($question->replicate()));
        });
        QuizSittingService::forgetCourse($quiz->course_id);

        return response()->json(['questions' => TeacherQuizService::questions($quiz->id), 'taken' => false], 201);
    }

    public function update(Request $request, Question $question, QuizSittingService $sittings)
    {
        $data = $this->validated($request->all());
        $taken = QuizController::isTaken($question->quiz);
        if ($taken && $data['type'] !== $question->type) {
            return $this->taken($question->quiz);
        }
        DB::transaction(function () use ($question, $data, $taken, $sittings) {
            $question->update($data);
            if ($taken) {
                $sittings->regrade($question);
            }
        });

        return response()->json(['question' => TeacherQuizService::question($question)]);
    }

    public function destroy(Question $question)
    {
        $quiz = $question->quiz;
        if ($refused = $this->taken($quiz)) {
            return $refused;
        }
        $question->delete();
        if ($quiz->status === 'published' && $quiz->questions()->doesntExist()) {
            $quiz->update(['status' => 'draft']);
        }
        QuizSittingService::forgetCourse($quiz->course_id);

        return response()->json(['deleted' => true]);
    }

    private function taken(Quiz $quiz)
    {
        return QuizController::isTaken($quiz) ? response()->json(['message' => 'taken'], 409) : null;
    }

    /** The question as it is stored: options without blanks or doubles, and an answer that is one of them. */
    private function validated(array $input): array
    {
        $data = validator($input, [
            'type' => 'required|in:mcq,true_false,fill_blank,essay',
            'question' => 'required|string|max:5000',
            'options' => 'nullable|array|max:'.self::MAX_OPTIONS,
            'options.*' => 'nullable|string|max:1000',
            'answers' => 'nullable|array|max:20',
            'answers.*' => 'nullable|string|max:1000',
            'points' => 'required|integer|min:1|max:100',
        ])->validate();
        $lines = fn ($rows) => collect($rows ?? [])->map(fn ($row) => trim((string) $row))->filter(fn ($row) => $row !== '')->unique()->values()->all();
        $options = $data['type'] === 'mcq' ? $lines($data['options'] ?? []) : [];
        $answers = $data['type'] === 'essay' ? [] : $lines($data['answers'] ?? []);

        $problem = match ($data['type']) {
            'mcq' => count($options) < 2 ? 'options' : (count($answers) !== 1 || ! in_array($answers[0], $options, true) ? 'answers' : null),
            'true_false' => $answers === ['true'] || $answers === ['false'] ? null : 'answers',
            'fill_blank' => $answers ? null : 'answers',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages([$problem => $problem === 'options' ? 'Write at least two different options.' : 'Choose the right answer.']);
        }

        return ['type' => $data['type'], 'question' => trim($data['question']), 'options' => $options, 'correct_answer' => $answers, 'points' => $data['points']];
    }
}
