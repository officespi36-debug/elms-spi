<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Quiz;

class GradingService
{
    public function grade(Quiz $quiz, array $answers): array
    {
        $quiz->loadMissing('questions');
        $totalPoints = 0;
        $earnedPoints = 0;
        $breakdown = [];

        foreach ($quiz->questions as $q) {
            $points = (float) ($q->points ?? 1);
            $totalPoints += $points;

            $userAnswer = $answers[$q->id] ?? $answers[(string) $q->id] ?? null;

            // A written answer is marked by the teacher; leaving it empty earns nothing.
            $correct = $q->type === 'essay' ? null : $this->isRight($q, $userAnswer);

            if ($correct === true) {
                $earnedPoints += $points;
            }

            $breakdown[$q->id] = [
                'correct' => $correct,
                'points'  => $points,
            ];
        }

        $score = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;
        $passed = $score >= (float) ($quiz->passing_score ?? 50);

        return [$score, $passed, $breakdown];
    }

    public function isRight(Question $question, mixed $answer): bool
    {
        return match ($question->type) {
            'mcq', 'multiple_choice' => $this->matchesOption($question, $answer),
            'true_false' => $this->matchesChoiceAnswer($answer, $question->correct_answer),
            'fill_blank' => $this->matchesFillBlankAnswer($answer, $question->correct_answer),
            default => false,
        };
    }

    /** Options can differ only in capitals, as "Int x" and "int x" do in a programming quiz. */
    private function matchesOption(Question $question, mixed $answer): bool
    {
        $options = array_filter($question->options ?? [], 'is_string');
        $right = array_values(array_intersect($options, (array) $question->correct_answer));
        $given = (array) $answer;

        return count($right) === 1 && count($given) === 1 && in_array($given[0], $options, true)
            ? $given[0] === $right[0]
            : $this->matchesChoiceAnswer($answer, $question->correct_answer);
    }

    protected function normalizeScalar(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return '';
        }
        if (is_scalar($value)) {
            return mb_strtolower(trim((string) $value), 'UTF-8');
        }
        return '';
    }

    protected function extractAnswerStrings(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        if (is_array($value)) {
            $flattened = [];
            foreach ($value as $item) {
                if (is_array($item)) {
                    foreach ($item as $sub) {
                        $norm = $this->normalizeScalar($sub);
                        if ($norm !== '') {
                            $flattened[] = $norm;
                        }
                    }
                } else {
                    $norm = $this->normalizeScalar($item);
                    if ($norm !== '') {
                        $flattened[] = $norm;
                    }
                }
            }
            return array_values(array_unique($flattened));
        }

        $norm = $this->normalizeScalar($value);
        return $norm !== '' ? [$norm] : [];
    }

    protected function matchesChoiceAnswer(mixed $userAnswer, mixed $correctAnswer): bool
    {
        $userList = $this->extractAnswerStrings($userAnswer);
        $correctList = $this->extractAnswerStrings($correctAnswer);

        if (empty($userList) || empty($correctList)) {
            return false;
        }

        // Single-answer comparison (most common: ['Option A'] vs 'Option A', or ['true'] vs 'true')
        if (count($correctList) === 1 && count($userList) === 1) {
            return $userList[0] === $correctList[0];
        }

        // Multi-answer comparison (order-independent set equality)
        sort($userList);
        sort($correctList);
        return $userList === $correctList;
    }

    protected function matchesFillBlankAnswer(mixed $userAnswer, mixed $correctAnswer): bool
    {
        $userStr = is_array($userAnswer)
            ? ($this->extractAnswerStrings($userAnswer)[0] ?? '')
            : $this->normalizeScalar($userAnswer);

        if ($userStr === '') {
            return false;
        }

        $acceptedAnswers = $this->extractAnswerStrings($correctAnswer);
        if (empty($acceptedAnswers)) {
            return false;
        }

        return in_array($userStr, $acceptedAnswers, true);
    }
}
