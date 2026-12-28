<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\Major;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** The official part of a student's profile: the student asks for a correction, the office decides. */
class AccountService
{
    /** What only the office may change. */
    public const OFFICIAL = ['name', 'student_code', 'major', 'class_name'];

    /** Notices a student may switch off => the kinds of notice they cover. Announcements, payments and certificates always arrive. */
    public const NOTICES = [
        'lessons' => ['lesson'],
        'work' => ['assignment', 'quiz'],
        'marks' => ['feedback'],
        'talk' => ['discussion'],
        'ai' => ['ai'],
        'badges' => ['badge'],
    ];

    public function __construct(private DiscussionDesk $desk)
    {
    }

    /** The class is new: added here as well, because "migrate" can fail during a deploy. */
    public static function ready(): void
    {
        StoredFiles::ensure('users.class_name', fn () => Schema::hasColumn('users', 'class_name'), function () {
            if (! Schema::hasColumn('users', 'class_name')) {
                Schema::table('users', fn (Blueprint $table) => $table->string('class_name', 60)->nullable());
            }
        });
    }

    /** @return array<string, bool> */
    public static function notices(User $user): array
    {
        $saved = is_array($user->preferences) ? ($user->preferences['notices'] ?? []) : [];

        return collect(self::NOTICES)->map(fn ($types, $key) => (bool) ($saved[$key] ?? true))->all();
    }

    /** @return list<string> the kinds of notice this student switched off */
    public static function silenced(User $user): array
    {
        return array_merge([], ...array_values(array_intersect_key(self::NOTICES, array_filter(self::notices($user), fn ($on) => ! $on))));
    }

    public static function current(User $user, string $field): string
    {
        return (string) ($field === 'major' ? $user->major?->name : $user->{$field});
    }

    /** A major is kept as "id|name", so that two majors of one name are never mixed up. */
    public static function shown(string $field, ?string $value): string
    {
        return $field === 'major' && preg_match('/^\d+\|(.*)$/su', (string) $value, $m) ? $m[1] : (string) $value;
    }

    public function ask(User $user, string $field, string $value, string $reason): ProfileChangeRequest
    {
        self::ready();
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        $wrong = fn (string $km, string $en) => throw ValidationException::withMessages(['new_value' => "{$km} ({$en})"]);

        if ($field === 'major') {
            $major = Major::find((int) $value) ?? $wrong('សូមជ្រើសជំនាញ។', 'Choose a major.');
            (int) $user->major_id === (int) $major->id && $wrong('នេះជាទិន្នន័យបច្ចុប្បន្នរួចហើយ។', 'This is already on your record.');
            $value = "{$major->id}|{$major->name}";
        } elseif ($value === self::current($user, $field)) {
            $wrong('នេះជាទិន្នន័យបច្ចុប្បន្នរួចហើយ។', 'This is already on your record.');
        }
        if ($field === 'student_code' && User::where('student_code', $value)->where('id', '!=', $user->id)->exists()) {
            $wrong('លេខនិស្សិតនេះមានអ្នកប្រើហើយ។', 'This student ID belongs to someone else.');
        }

        return DB::transaction(function () use ($user, $field, $value, $reason, $wrong) {
            // One open request for each field, also when the button is pressed twice.
            User::whereKey($user->id)->lockForUpdate()->first();
            ProfileChangeRequest::where(['user_id' => $user->id, 'field_name' => $field, 'status' => 'pending'])->exists()
                && $wrong('អ្នកមានសំណើមួយកំពុងរង់ចាំរួចហើយ។', 'You already have a request waiting for this.');
            $row = ProfileChangeRequest::create([
                'user_id' => $user->id, 'field_name' => $field, 'old_value' => self::current($user, $field),
                'new_value' => $value, 'reason' => trim($reason), 'status' => 'pending',
            ]);
            AdminInboxService::forget();

            return $row;
        });
    }

    /** Applies the change, or refuses it, and tells the student. */
    public function decide(ProfileChangeRequest $asked, User $admin, bool $approve, ?string $note): void
    {
        self::ready();
        $student = DB::transaction(function () use ($asked, $admin, $approve, $note) {
            $row = ProfileChangeRequest::whereKey($asked->id)->lockForUpdate()->firstOrFail();
            abort_if($row->status !== 'pending', 409, 'សំណើនេះបានសម្រេចរួចហើយ (This request was already decided)');
            $student = User::findOrFail($row->user_id);
            if ($approve) {
                $this->apply($student, $row->field_name, (string) $row->new_value);
            }
            $row->update([
                'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $admin->id,
                'reviewed_at' => now(), 'admin_notes' => $note ?: null,
            ]);

            return $student;
        });
        AdminInboxService::forget();
        app(DashboardAnalyticsService::class)->invalidateUserCache($student->id);

        if ($asked->field_name === 'id_card') {
            $approve
                ? $this->desk->tell($student, 'កាតនិស្សិតថ្មីរួចរាល់ហើយ', 'Your new student card is ready', (string) $note, '/student/profile?tab=id-card')
                : $this->desk->tell($student, 'ការិយាល័យមិនទាន់ចេញកាតថ្មីទេ', 'The office has not given a new card', (string) $note, '/student/profile?tab=id-card');

            return;
        }
        $what = self::shown($asked->field_name, $asked->new_value).($note ? " — {$note}" : '');
        $approve
            ? $this->desk->tell($student, 'ការិយាល័យបានកែព័ត៌មានរបស់អ្នក', 'The office corrected your record', $what, '/student/profile?tab=official')
            : $this->desk->tell($student, 'សំណើកែព័ត៌មានមិនត្រូវបានអនុម័ត', 'Your correction was not approved', $what, '/student/profile?tab=official');
    }

    private function apply(User $student, string $field, string $value): void
    {
        $wrong = fn (string $km, string $en) => throw ValidationException::withMessages(['answer' => "{$km} ({$en})"]);
        switch ($field) {
            case 'major':
                $major = (preg_match('/^(\d+)\|/', $value, $m) ? Major::with('department')->find((int) $m[1]) : Major::with('department')->where('name', $value)->first())
                    ?? $wrong('រកមិនឃើញជំនាញនេះទេ។', 'This major no longer exists.');
                $student->update(['major_id' => $major->id]);
                AcademicRecord::where('user_id', $student->id)->update([
                    'major_id' => $major->id, 'department_id' => $major->department_id, 'faculty_id' => $major->department?->faculty_id,
                ]);
                break;
            case 'student_code':
                User::where('student_code', $value)->where('id', '!=', $student->id)->exists()
                    && $wrong('លេខនិស្សិតនេះមានអ្នកប្រើហើយ។', 'This student ID belongs to someone else.');
                $student->update(['student_code' => $value]);
                break;
            case 'id_card':
                IdCardService::replace($student);
                break;
            case 'name': case 'name_kh': case 'dob': case 'class_name':
                $student->update([$field => $value]);
                break;
            default:
                $wrong('មិនស្គាល់ព័ត៌មាននេះទេ។', 'Unknown field.');
        }
    }
}
