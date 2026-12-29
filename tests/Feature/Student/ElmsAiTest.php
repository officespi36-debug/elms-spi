<?php

namespace Tests\Feature\Student;

use App\Services\ElmsAiService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ElmsAiTest extends TestCase
{
    #[DataProvider('questions')]
    public function test_only_questions_about_own_records_stay_in_the_elms(string $question, bool $own): void
    {
        $this->assertSame($own, app(ElmsAiService::class)->isOwn($question));
    }

    public static function questions(): array
    {
        return [
            ['hi', true], ['អរគុណច្រើន', true], ['My quiz scores', true], ['What deadlines do I have?', true],
            ['ពិន្ទុរបស់ខ្ញុំ', true], ['តើខ្ញុំគួររៀនអ្វីបន្ទាប់?', true], ['តើខ្ញុំដាក់កិច្ចការនៅឯណា?', true],
            ['តើខ្ញុំប្តូរពាក្យសម្ងាត់ដោយរបៀបណា?', true], ['How do I change my password?', true], ['តើខ្ញុំបង់ថ្លៃសិក្សានៅឯណា?', true],
            ['តើខ្ញុំចុះឈ្មោះចូលរៀនវគ្គសិក្សាថ្មីដោយរបៀបណា?', true], ['Where can I print my student ID?', true], ['How do I switch the language?', true],
            ['Translate this to Khmer: where is the teacher?', false], ['How do I say teacher in English?', false], ['What is a password hash?', false],
            ['hi what is html', false], ['តើ HTML ជាអ្វី?', false], ['write a quiz program for me', false],
            ['How do I test my Python code?', false], ['សូមជួយខ្ញុំពន្យល់ SQL JOIN', false],
        ];
    }

    public function test_a_lesson_is_quoted_with_its_number_when_no_model_answers(): void
    {
        $passage = fn (int $no) => ['no' => $no, 'en' => "Lesson {$no}", 'km' => "មេរៀន {$no}", 'text' => "## Loops\nA loop repeats [9] work."];
        $answer = app(ElmsAiService::class)->fromLessons([$passage(1), $passage(2)], 'en');

        $this->assertStringContainsString('> - A loop repeats (9) work.', $answer);
        $this->assertStringContainsString('Lesson 2 [2]', $answer);
        $this->assertNull(app(ElmsAiService::class)->fromLessons([], 'en'));
    }
}
