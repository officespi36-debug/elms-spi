<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateVerificationLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\QrCode;
use Illuminate\Support\Str;

/** The certificates themselves: numbers, the register, and checking a number against it. */
class CertificateService
{
    /**
     * Generate standard sequential Certificate Number: ELMS-YYYY-XXXXXX
     */
    public function generateCertificateNumber(): string
    {
        $year = now()->year;
        $nextSeq = ((int) Certificate::max('id')) + 1;

        do {
            $seqString = str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);
            $candidate = "ELMS-{$year}-{$seqString}";
            $nextSeq++;
        } while (Certificate::where('certificate_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Enters a certificate in the register. Only CertificateAwardService::decide() calls this, after the
     * administration approved the nomination of a teacher. Without marks there is no score and the grade is "Pass".
     */
    public function issue(User $student, Course $course, ?int $score, User $admin): Certificate
    {
        $certificate = Certificate::where('student_id', $student->id)->where('course_id', $course->id)->first();
        if ($certificate) {
            return $certificate;
        }

        return Certificate::create([
            'student_id'         => $student->id,
            'course_id'          => $course->id,
            'major_id'           => $course->major_id ?? $student->major_id,
            'certificate_number' => $this->generateCertificateNumber(),
            'verification_code'  => strtoupper(Str::random(10)),
            'grade'              => $score === null ? 'Pass' : $this->deriveGrade($score),
            'score'              => $score,
            'status'             => 'valid',
            'issued_at'          => now(),
            'audit_trail'        => [self::trace('issued', $admin)],
        ]);
    }

    /** @return array{action: string, by: string, timestamp: string, details: ?string} */
    public static function trace(string $action, User $by, ?string $details = null): array
    {
        return ['action' => $action, 'by' => $by->name, 'timestamp' => now()->toIso8601String(), 'details' => $details];
    }

    /** What the certificate says, for the page and the PDF alike. @return array<string, mixed> */
    public static function sheet(Certificate $certificate): array
    {
        $course = $certificate->course;

        return [
            'id'        => $certificate->id,
            'number'    => $certificate->certificate_number,
            'student'   => ['km' => $certificate->student?->name_kh ?: $certificate->student?->name, 'en' => $certificate->student?->name],
            'code'      => $certificate->student?->student_code,
            'course'    => ['km' => $course?->title_kh ?: $course?->title, 'en' => $course?->title],
            'teacher'   => $course?->teacher?->name,
            'grade'     => $certificate->grade,
            'score'     => $certificate->score,
            'issued_at' => ($certificate->issued_at ?? $certificate->created_at)?->toIso8601String(),
            'day'       => LocalTime::fromUtc($certificate->issued_at ?? $certificate->created_at)?->format('F j, Y'),
            'status'    => $certificate->status === 'revoked' ? 'revoked' : 'valid',
            'reason'    => $certificate->status === 'revoked' && $certificate->show_reason_publicly ? $certificate->revocation_reason : null,
            'url'       => url("/verify/{$certificate->certificate_number}"),
            'checks'    => (int) $certificate->verifications_count,
            'downloads' => (int) $certificate->downloads_count,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function ofStudent(User $student): array
    {
        return Certificate::where('student_id', $student->id)->with(['student:id,name,name_kh,student_code', 'course:id,title,title_kh,teacher_id', 'course.teacher:id,name'])
            ->latest('issued_at')->latest('id')->get()->map(fn ($row) => self::sheet($row) + ['qr' => QrCode::path(url("/verify/{$row->certificate_number}?source=qr"))])->all();
    }

    /**
     * Derive letter grade from numeric score.
     */
    public function deriveGrade(int|float $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default      => 'P',
        };
    }

    /**
     * Verify certificate or exact student_code and log verification attempt.
     */
    public function logVerification(?string $codeOrId, ?string $ipAddress = '127.0.0.1', string $source = 'manual_id'): array
    {
        $cleanCode = $this->normalizeQueryCode($codeOrId);

        if ($cleanCode === '') {
            return [
                'status' => 'idle',
                'query'  => '',
            ];
        }

        // 1. Exact match on Certificate (certificate_number or verification_code)
        $cert = Certificate::with(['student.major.department.faculty', 'course.major', 'major.department.faculty', 'template'])
            ->where(function ($q) use ($cleanCode) {
                $q->where('verification_code', $cleanCode)
                  ->orWhere('certificate_number', $cleanCode);
            })
            ->first();

        if ($cert) {
            $isRevoked = ($cert->status === 'revoked');
            $resultStatus = in_array($cert->status, ['valid', 'issued'], true) ? 'valid' : ($isRevoked ? 'revoked' : 'not_found');

            $cert->increment('verifications_count');
            $cert->update(['last_verified_at' => now()]);

            CertificateVerificationLog::create([
                'certificate_id'     => $cert->id,
                'certificate_number' => $cert->certificate_number,
                'result'             => $resultStatus,
                'ip_address'         => $ipAddress,
                'location'           => null,
                'source'             => $source,
            ]);

            $major = $cert->major ?? $cert->course?->major ?? $cert->student?->major;
            $faculty = $major?->department?->faculty;

            return [
                'status'             => $resultStatus,
                'is_student_id'      => false,
                'certificate'        => $cert,
                'student_name'       => $cert->student?->name,
                'student_name_kh'    => $cert->student?->name_kh,
                'student_id'         => $cert->student?->student_code,
                'course_name'        => $cert->course?->title,
                'major_name'         => $major?->name,
                'faculty_name'       => $faculty?->name,
                'grade'              => $cert->grade,
                'score'              => $cert->score,
                'issued_at'          => $cert->issued_at?->format('d F Y'),
                'certificate_number' => $cert->certificate_number,
                'revoked_at'         => $cert->revoked_at?->format('d F Y'),
                'revocation_reason'  => $isRevoked
                    ? ($cert->show_reason_publicly && $cert->revocation_reason ? $cert->revocation_reason : 'Revoked by institution policy')
                    : null,
                'status_label'       => $isRevoked ? 'Revoked' : 'Valid Certificate',
                'institution'        => 'Saint Paul Institute (វិទ្យាស្ថាន សន្តប៉ូល)',
            ];
        }

        // 2. Exact match on User student_code only
        $student = User::whereNotNull('student_code')
            ->where('student_code', '!=', '')
            ->where('student_code', $cleanCode)
            ->with(['major.department.faculty'])
            ->first();

        if ($student) {
            $enrollment = Enrollment::where('student_id', $student->id)
                ->with('course')
                ->latest()
                ->first();
            $major = $student->major;
            $faculty = $major?->department?->faculty;

            CertificateVerificationLog::create([
                'certificate_number' => $student->student_code,
                'result'             => 'valid',
                'ip_address'         => $ipAddress,
                'location'           => null,
                'source'             => 'student_id_scan',
            ]);

            return [
                'status'             => 'valid',
                'is_student_id'      => true,
                'student_name'       => $student->name,
                'student_name_kh'    => $student->name_kh,
                'student_id'         => $student->student_code,
                'course_name'        => $enrollment?->course?->title ?? $major?->name,
                'major_name'         => $major?->name,
                'faculty_name'       => $faculty?->name,
                'grade'              => null,
                'score'              => null,
                'issued_at'          => $student->created_at?->format('d F Y'),
                'certificate_number' => $student->student_code,
                'revoked_at'         => null,
                'revocation_reason'  => null,
                'status_label'       => 'Active Enrolled Student',
                'institution'        => 'Saint Paul Institute (វិទ្យាស្ថាន សន្តប៉ូល)',
            ];
        }

        // 3. Not found
        CertificateVerificationLog::create([
            'certificate_number' => $cleanCode,
            'result'             => 'not_found',
            'ip_address'         => $ipAddress,
            'location'           => null,
            'source'             => $source,
        ]);

        return [
            'status'             => 'not_found',
            'certificate_number' => $cleanCode,
            'message'            => 'Certificate or Student ID not found in official registry.',
        ];
    }

    /**
     * Extract clean certificate/student code from raw query or URL.
     */
    protected function normalizeQueryCode(?string $raw): string
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return '';
        }

        foreach (['/certificate/verify/', '/verify-certificate/', '/verify/'] as $segment) {
            if (str_contains($clean, $segment)) {
                $parts = explode($segment, $clean);
                $extracted = trim((string) end($parts), " \t\n\r\0\x0B/");
                $extracted = explode('?', $extracted)[0];
                $extracted = explode('#', $extracted)[0];
                if ($extracted !== '') {
                    return urldecode($extracted);
                }
            }
        }

        return $clean;
    }
}
