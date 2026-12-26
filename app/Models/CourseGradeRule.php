<?php

namespace App\Models;

use App\Services\StoredFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How the teacher of a course works out its result: what each kind of work counts, in percent, and the pass mark.
 * A course without a rule shows the plain average and no pass or fail.
 *
 * @property int $id
 * @property int $course_id
 * @property int $quizzes
 * @property int $exams
 * @property int $assignments
 * @property int $attendance
 * @property int $pass_mark
 */
class CourseGradeRule extends Model
{
    public const PARTS = ['quizzes', 'exams', 'assignments', 'attendance'];

    protected $fillable = ['course_id', 'quizzes', 'exams', 'assignments', 'attendance', 'pass_mark'];

    protected $casts = ['course_id' => 'integer', 'quizzes' => 'integer', 'exams' => 'integer', 'assignments' => 'integer', 'attendance' => 'integer', 'pass_mark' => 'integer'];

    public static function createSchema(): void
    {
        if (! Schema::hasTable('course_grade_rules')) {
            Schema::create('course_grade_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->unique()->constrained()->cascadeOnDelete();
                foreach (self::PARTS as $part) {
                    $table->unsignedTinyInteger($part)->default(0);
                }
                $table->unsignedTinyInteger('pass_mark')->default(50);
                $table->timestamps();
            });
        }
    }

    public static function ready(): void
    {
        StoredFiles::ensure('course_grade_rules', fn () => Schema::hasTable('course_grade_rules'), fn () => self::createSchema());
    }

    /**
     * @param  array<string, int|null>  $scores  the average of each part, null while it has no score
     * @param  array<string, int>  $open  how much work of each part is not done or not marked yet
     * @return array{average: int|null, final: bool, passed: bool|null, pass_mark: int, parts: list<array{key: string, weight: int, score: int|null, open: int}>}
     */
    public function result(array $scores, array $open): array
    {
        $parts = collect(self::PARTS)->filter(fn ($part) => $this->{$part} > 0)
            ->map(fn ($part) => ['key' => $part, 'weight' => $this->{$part}, 'score' => $scores[$part] ?? null, 'open' => $open[$part] ?? 0])->values();
        $known = $parts->whereNotNull('score');
        // Until every part has a score, the parts that have one share the whole weight, and the result is not final.
        $average = $known->isEmpty() ? null : (int) round($known->sum(fn ($p) => $p['weight'] * $p['score']) / $known->sum('weight'));
        $final = $known->isNotEmpty() && $known->count() === $parts->count() && $parts->sum('open') === 0;

        return ['average' => $average, 'final' => $final, 'passed' => $final ? $average >= $this->pass_mark : null, 'pass_mark' => $this->pass_mark, 'parts' => $parts->all()];
    }
}
