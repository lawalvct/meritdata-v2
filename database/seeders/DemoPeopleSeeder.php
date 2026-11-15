<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Services\CurrentTerm;
use App\Services\StudentRegistrar;
use Illuminate\Database\Seeder;

/**
 * Local demo people: staff profiles for the demo staff and admin accounts, the demo student and
 * parent given real records, and a handful of extra JSS 1 students.
 */
class DemoPeopleSeeder extends Seeder
{
    public function run(CurrentTerm $currentTerm, StudentRegistrar $registrar): void
    {
        foreach (['admin' => ['Mrs', 'female', 'ADM/0001'], 'STF/0001' => ['Mr', 'male', 'STF/0001']] as $username => [$title, $gender, $staffNo]) {
            $user = User::query()->where('username', $username)->first();

            if ($user) {
                Staff::query()->firstOrCreate(['user_id' => $user->id], ['staff_no' => $staffNo, 'title' => $title, 'gender' => $gender]);
            }
        }

        $session = $currentTerm->session();
        $jss1 = SchoolClass::query()->where('name', 'JSS 1')->first();

        if (! $session || ! $jss1) {
            return;
        }

        $studentUser = User::query()->where('username', 'MSDL/2026/0001')->first();

        if ($studentUser && ! Student::query()->where('user_id', $studentUser->id)->exists()) {
            $student = Student::query()->create([
                'user_id' => $studentUser->id,
                'admission_no' => $studentUser->username,
                'first_name' => 'Tolu',
                'last_name' => 'Adebayo',
                'gender' => 'male',
                'date_of_birth' => '2014-03-21',
                'admitted_on' => '2026-09-14',
            ]);
            Enrollment::query()->create(['student_id' => $student->id, 'academic_session_id' => $session->id, 'school_class_id' => $jss1->id]);

            $parentUser = User::query()->where('username', '08030000001')->first();

            if ($parentUser) {
                $guardian = Guardian::query()->create(['user_id' => $parentUser->id, 'name' => $parentUser->name, 'phone' => '08030000001']);
                $student->guardians()->attach($guardian->id, ['relationship' => 'mother', 'is_primary' => true]);
            }
        }

        $extra = [
            ['Aisha', 'Bello', 'female', '08031110001', 'Hauwa Bello'],
            ['Chinedu', 'Okeke', 'male', '08031110002', 'Ngozi Okeke'],
            ['Kemi', 'Adeyemi', 'female', '08031110003', 'Bola Adeyemi'],
            ['Emeka', 'Nwosu', 'male', '08031110004', 'Ifeoma Nwosu'],
        ];

        foreach ($extra as [$first, $last, $gender, $phone, $parent]) {
            if (Student::query()->where('first_name', $first)->where('last_name', $last)->doesntExist()) {
                $registrar->register([
                    'first_name' => $first, 'last_name' => $last, 'gender' => $gender,
                    'school_class_id' => $jss1->id, 'guardian_name' => $parent, 'guardian_phone' => $phone, 'relationship' => 'mother',
                ]);
            }
        }
    }
}
