<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a student together with their login, class enrollment and parent link (REBUILD_PLAN §5.3).
 */
class StudentRegistrar
{
    public function __construct(private AdmissionNumber $admissionNumbers, private CurrentTerm $currentTerm) {}

    /**
     * The result carries the temporary password, which is shown once (login slips) and never stored in plain text.
     *
     * @param  array<string, mixed>  $data  student fields plus school_class_id and optional guardian_name, guardian_phone, guardian_email, relationship
     * @return array{student: Student, password: string}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $admissionNo = $data['admission_no'] ?? $this->admissionNumbers->next();
            $password = self::temporaryPassword();

            $name = trim($data['last_name'].' '.$data['first_name'].' '.($data['middle_name'] ?? ''));

            $user = User::query()->create([
                'name' => $name,
                'username' => $admissionNo,
                'password' => $password,
                'role' => Role::Student,
                'must_change_password' => true,
            ]);

            $student = Student::query()->create([
                ...collect($data)->only((new Student)->getFillable())->all(),
                'user_id' => $user->id,
                'admission_no' => $admissionNo,
                'admitted_on' => $data['admitted_on'] ?? today(),
            ]);

            $session = $this->currentTerm->session();

            if ($session && ! empty($data['school_class_id'])) {
                Enrollment::query()->create([
                    'student_id' => $student->id,
                    'academic_session_id' => $session->id,
                    'school_class_id' => $data['school_class_id'],
                ]);
            }

            if (! empty($data['guardian_phone'])) {
                $this->linkGuardian($student, $data);
            }

            return ['student' => $student, 'password' => $password];
        });
    }

    /**
     * Find or create the parent by phone number (one parent account sees every child) and link them.
     *
     * @param  array<string, mixed>  $data
     */
    public function linkGuardian(Student $student, array $data): Guardian
    {
        $phone = self::normalizePhone($data['guardian_phone']);

        $guardian = Guardian::withTrashed()->firstOrNew(['phone' => $phone]);

        if ($guardian->trashed()) {
            $guardian->restore();
        }

        if (! $guardian->exists) {
            $guardian->fill([
                'name' => $data['guardian_name'] ?? 'Parent',
                'email' => $data['guardian_email'] ?? null,
            ])->save();
        }

        if (! $guardian->user_id) {
            $user = User::query()->firstOrCreate(
                ['username' => $phone],
                [
                    'name' => $guardian->name,
                    'phone' => $phone,
                    'email' => $guardian->email ?: null,
                    'password' => self::temporaryPassword(),
                    'role' => Role::Parent,
                    'must_change_password' => true,
                ],
            );
            $guardian->update(['user_id' => $user->id]);
        }

        $student->guardians()->syncWithoutDetaching([
            $guardian->id => [
                'relationship' => $data['relationship'] ?? 'guardian',
                'is_primary' => $student->guardians()->doesntExist(),
            ],
        ]);

        return $guardian;
    }

    /**
     * Turn "+234 803 123 4567" into "08031234567".
     */
    public static function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return strlen($digits) === 13 && str_starts_with($digits, '234') ? '0'.substr($digits, 3) : $digits;
    }

    /**
     * Six characters without look-alikes (no 0/O, 1/l/I), printed on login slips.
     */
    public static function temporaryPassword(): string
    {
        return collect(str_split('abcdefghjkmnpqrstuvwxyz23456789'))->random(6)->implode('') ?: Str::random(6);
    }
}
