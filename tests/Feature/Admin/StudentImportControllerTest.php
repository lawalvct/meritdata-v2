<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class StudentImportControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private function csv(string $body): UploadedFile
    {
        $header = 'first_name,middle_name,last_name,gender,date_of_birth,class,guardian_name,guardian_phone,guardian_email,relationship,religion,address';

        return UploadedFile::fake()->createWithContent('students.csv', $header."\n".$body);
    }

    public function test_preview_flags_bad_rows_and_import_skips_them(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create(['name' => 'JSS 1']);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.students.import.preview'), ['file' => $this->csv(implode("\n", [
            'Tolu,,Adebayo,M,21/03/2014,jss 1,Funmi Adebayo,0803 123 4567,,mother,,',
            'Bola,,Ojo,female,2014-02-30,JSS 1,,,,,,',
            'Ada,,Eze,female,,SSS 9,,,,,,',
            ',,,,,,,,,,,',
        ]))]);

        $response->assertOk()->assertSee('1 ready')->assertSee('2 with problems')
            ->assertSee('Date of birth is not a valid date')
            ->assertSee('Class "SSS 9" was not found.');

        $token = $response->viewData('token');

        $this->actingAs($admin)->post(route('admin.students.import.store'), ['token' => $token])
            ->assertOk()->assertSee('1 student imported, 2 skipped');

        $student = Student::query()->firstOrFail();
        $this->assertSame('male', $student->gender);
        $this->assertSame('2014-03-21', $student->date_of_birth->toDateString());
        $this->assertSame('08031234567', $student->guardians->first()->phone);
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'school_class_id' => $class->id]);
    }

    public function test_file_missing_required_columns_is_refused(): void
    {
        $this->actingAs($this->admin())->post(route('admin.students.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('s.csv', "name,class\nTolu,JSS 1\n"),
        ])->assertSessionHas('error');
    }

    public function test_import_token_is_single_use_and_tied_to_the_uploader(): void
    {
        $this->activateTerm();
        SchoolClass::factory()->create(['name' => 'JSS 1']);

        $token = $this->actingAs($this->admin())
            ->post(route('admin.students.import.preview'), ['file' => $this->csv('Tolu,,Adebayo,male,,JSS 1,,,,,,')])
            ->viewData('token');

        $this->actingAs($this->admin())->post(route('admin.students.import.store'), ['token' => $token])
            ->assertRedirect(route('admin.students.import.create'));
        $this->assertSame(0, Student::query()->count());
    }

    public function test_template_downloads_with_the_expected_header(): void
    {
        $content = $this->actingAs($this->admin())->get(route('admin.students.import.template'))->assertOk()->streamedContent();

        $this->assertStringStartsWith('first_name,middle_name,last_name,gender,date_of_birth,class', $content);
    }

    public function test_import_creates_enrollments_in_the_active_session(): void
    {
        $this->activateTerm();
        SchoolClass::factory()->create(['name' => 'JSS 1']);

        $token = $this->actingAs($admin = $this->admin())
            ->post(route('admin.students.import.preview'), ['file' => $this->csv("Tolu,,Adebayo,male,,JSS 1,,,,,,\nAda,,Eze,female,,JSS 1,,,,,,")])
            ->viewData('token');
        $this->actingAs($admin)->post(route('admin.students.import.store'), ['token' => $token]);

        $this->assertSame(2, Enrollment::query()->where('academic_session_id', config('school.active_session_id'))->count());
    }
}
