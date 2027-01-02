<?php

use App\Models\Deadline;
use App\Models\Quiz;
use App\Support\Programs;
use App\Support\SampleAssignments;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** The sample assignments told students to read instructions that did not exist. What a teacher wrote stays. */
    public function up(): void
    {
        $assignments = Quiz::where('type', 'assignment')->with('course.major')->get();
        foreach ($assignments as $assignment) {
            $deadlines = Deadline::where('linked_type', 'quiz')->where('linked_id', $assignment->id)->whereIn('message_kh', SampleAssignments::EMPTY)->get();
            if ($deadlines->isEmpty()) {
                continue;
            }
            // An exercise in C inside a course of another program is left for its teacher to decide on.
            $program = Programs::ofMajor($assignment->course?->major);
            if ($program && $program !== 'IT' && in_array($assignment->title, SampleAssignments::C_ONLY, true)) {
                continue;
            }
            if ($text = SampleAssignments::instructions($assignment->title)) {
                $deadlines->each->update(['message_kh' => $text['km'], 'message_en' => $text['en']]);
            }
        }
    }

    public function down(): void
    {
        // The old text said nothing, so there is nothing to bring back.
    }
};
