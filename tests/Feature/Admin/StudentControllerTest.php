<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TermResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(SchoolClass $class, array $overrides = []): array
    {
        return [
            'first_name' => 'Tolu', 'last_name' => 'Adebayo', 'gender' => 'male',
            'school_class_id' => $class->id,
            'guardian_name' => 'Funmilayo Adebayo', 'guardian_phone' => '+234 803 123 4567', 'relationship' => 'mother',
            ...$overrides,
        ];
    }

    public function test_adding_a_student_creates_login_enrollment_and_parent(): void
    {
        $this->defaultScheme();
        $session = $this->activateTerm()->academicSession;
        $class = SchoolClass::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class));

        $student = Student::query()->firstOrFail();
        $response->assertRedirect(route('admin.students.show', $student));
        $this->assertSame('MSDL/'.now()->year.'/0001', $student->admission_no);

        $user = $student->user;
        $this->assertSame(Role::Student, $user->role);
        $this->assertSame($student->admission_no, $user->username);
        $this->assertTrue($user->must_change_password);

        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'academic_session_id' => $session->id, 'school_class_id' => $class->id]);

        $guardian = $student->guardians->firstOrFail();
        $this->assertSame('08031234567', $guardian->phone);
        $this->assertSame(Role::Parent, $guardian->user->role);
        $this->assertTrue((bool) $guardian->pivot->is_primary);
    }

    public function test_temporary_password_is_shown_once_and_works(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class));

        preg_match('/temporary password: (\S+) /', session('status'), $match);
        $this->assertTrue(Hash::check($match[1], Student::query()->first()->user->password));
        $response->assertSessionHas('status');
    }

    public function test_second_child_of_the_same_parent_reuses_the_parent_account(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class));
        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class, ['first_name' => 'Bola', 'guardian_phone' => '08031234567']));

        $this->assertSame(1, Guardian::query()->count());
        $this->assertSame(1, User::query()->where('role', Role::Parent)->count());
        $this->assertSame(2, Guardian::query()->first()->students()->count());
        $this->assertSame(['MSDL/'.now()->year.'/0001', 'MSDL/'.now()->year.'/0002'], Student::query()->orderBy('id')->pluck('admission_no')->all());
    }

    public function test_a_student_cannot_be_added_before_an_active_term_exists(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class))->assertStatus(409);
        $this->assertSame(0, Student::query()->count());
    }

    public function test_changing_class_updates_this_sessions_enrollment_and_keeps_other_sessions(): void
    {
        $this->defaultScheme();
        $old = $this->academicSession('2025/2026');
        $this->activateTerm();
        $from = SchoolClass::factory()->create();
        $to = SchoolClass::factory()->create();
        $student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $old->id, 'school_class_id' => $from->id]);
        Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => config('school.active_session_id'), 'school_class_id' => $from->id]);

        $this->actingAs($this->admin())->put(route('admin.students.update', $student), $this->payload($to, [
            'first_name' => $student->first_name, 'last_name' => $student->last_name, 'status' => 'active', 'guardian_name' => null, 'guardian_phone' => null,
        ]))->assertRedirect(route('admin.students.show', $student));

        $this->assertSame($from->id, Enrollment::query()->where(['student_id' => $student->id, 'academic_session_id' => $old->id])->value('school_class_id'));
        $this->assertSame($to->id, Enrollment::query()->where(['student_id' => $student->id, 'academic_session_id' => config('school.active_session_id')])->value('school_class_id'));
    }

    public function test_withdrawing_a_student_deactivates_their_login(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.students.update', $student), $this->payload($class, [
            'first_name' => $student->first_name, 'last_name' => $student->last_name, 'status' => 'withdrawn', 'guardian_name' => null, 'guardian_phone' => null,
        ]));

        $this->assertFalse($student->user->fresh()->is_active);
    }

    public function test_list_filters_by_class_and_search(): void
    {
        $this->activateTerm();
        $sessionId = config('school.active_session_id');
        $a = SchoolClass::factory()->create();
        $b = SchoolClass::factory()->create();
        $inA = Student::factory()->create(['first_name' => 'Zainab', 'last_name' => 'Yusuf']);
        $inB = Student::factory()->create(['first_name' => 'Peter', 'last_name' => 'Obi']);
        Enrollment::factory()->create(['student_id' => $inA->id, 'academic_session_id' => $sessionId, 'school_class_id' => $a->id]);
        Enrollment::factory()->create(['student_id' => $inB->id, 'academic_session_id' => $sessionId, 'school_class_id' => $b->id]);

        $this->actingAs($this->admin())->get(route('admin.students.index', ['class' => $a->id]))
            ->assertSee('Yusuf')->assertDontSee('Obi');
        $this->actingAs($this->admin())->get(route('admin.students.index', ['q' => 'Obi']))
            ->assertSee('Obi')->assertDontSee('Yusuf');
    }

    public function test_photo_is_stored_privately_and_shown_inline(): void
    {
        Storage::fake('local');
        $this->activateTerm();
        $class = SchoolClass::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.students.store'), $this->payload($class, [
            'photo' => UploadedFile::fake()->image('p.jpg', 600, 800),
        ]));

        $student = Student::query()->firstOrFail();
        Storage::disk('local')->assertExists($student->photo_path);
        $this->actingAs($this->admin())->get(route('admin.students.show', $student))->assertSee('data:image/jpeg;base64', false);
    }

    public function test_staff_cannot_open_the_student_list(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.students.index'))->assertForbidden();
    }

    public function test_the_student_list_offers_deletion_only_for_unused_records(): void
    {
        $unused = Student::factory()->create();
        $enrolled = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $enrolled->id]);

        $this->actingAs($this->admin())->get(route('admin.students.index'))->assertOk()
            ->assertSeeHtml('action="'.route('admin.students.destroy', $unused).'"')
            ->assertDontSeeHtml('action="'.route('admin.students.destroy', $enrolled).'"');
    }

    public function test_an_admin_can_delete_an_unused_student_and_their_login(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->admin())->delete(route('admin.students.destroy', $student))
            ->assertRedirect(route('admin.students.index'))->assertSessionHas('status');

        $this->assertSoftDeleted($student);
        $this->assertSoftDeleted('users', ['id' => $student->user_id]);
        $this->delete(route('admin.students.destroy', $student))->assertNotFound();
    }

    #[TestWith(['enrollment'])]
    #[TestWith(['guardian'])]
    #[TestWith(['elective'])]
    #[TestWith(['score'])]
    #[TestWith(['result'])]
    public function test_linked_students_cannot_be_deleted(string $link): void
    {
        $student = Student::factory()->create();
        $term = $this->academicSession()->terms()->firstOrFail();
        $class = SchoolClass::factory()->create();
        $scoreData = ['student_id' => $student->id, 'school_class_id' => $class->id, 'term_id' => $term->id];

        match ($link) {
            'enrollment' => Enrollment::factory()->create(['student_id' => $student->id, 'academic_session_id' => $term->academic_session_id]),
            'guardian' => $student->guardians()->attach(Guardian::factory()->create(['deleted_at' => now()])->id),
            'elective' => $student->electives()->attach(Subject::factory()->create()->id, ['academic_session_id' => $term->academic_session_id]),
            'score' => Score::factory()->create([...$scoreData, 'subject_id' => Subject::factory()->create()->id]),
            'result' => TermResult::query()->create($scoreData),
        };

        $this->actingAs($this->admin())->delete(route('admin.students.destroy', $student))
            ->assertRedirect(route('admin.students.index'))->assertSessionHas('error');

        $this->assertNotSoftDeleted($student);
        $this->assertNotSoftDeleted('users', ['id' => $student->user_id]);
    }

    public function test_students_with_login_sessions_cannot_be_deleted(): void
    {
        $student = Student::factory()->create();
        DB::table('sessions')->insert(['id' => 'student-session', 'user_id' => $student->user_id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($this->admin())->delete(route('admin.students.destroy', $student))
            ->assertRedirect(route('admin.students.index'))->assertSessionHas('error');

        $this->assertNotSoftDeleted($student);
        $this->assertNotSoftDeleted('users', ['id' => $student->user_id]);
    }

    public function test_staff_cannot_delete_students(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->staff()->create())->delete(route('admin.students.destroy', $student))->assertForbidden();

        $this->assertNotSoftDeleted($student);
    }

    public function test_student_pages_render(): void
    {
        $this->activateTerm();
        $student = Student::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.students.index'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.students.create'))->assertOk();
        $this->actingAs($this->admin())->get(route('admin.students.show', $student))->assertOk()->assertSee($student->admission_no);
        $this->actingAs($this->admin())->get(route('admin.students.edit', $student))->assertOk();
    }

    public function test_export_downloads_the_filtered_list_as_excel_with_parent_details(): void
    {
        $this->activateTerm();
        $sessionId = config('school.active_session_id');
        $a = SchoolClass::factory()->create(['name' => 'JSS 1']);
        $b = SchoolClass::factory()->create(['name' => 'JSS 2']);
        $inA = Student::factory()->create(['first_name' => 'Zainab', 'last_name' => 'Yusuf', 'gender' => 'female']);
        $inB = Student::factory()->create(['first_name' => 'Peter', 'last_name' => 'Obi']);
        Enrollment::factory()->create(['student_id' => $inA->id, 'academic_session_id' => $sessionId, 'school_class_id' => $a->id]);
        Enrollment::factory()->create(['student_id' => $inB->id, 'academic_session_id' => $sessionId, 'school_class_id' => $b->id]);
        $inA->guardians()->attach(Guardian::factory()->create(['name' => 'Mrs Yusuf', 'phone' => '08031234567'])->id, ['relationship' => 'mother', 'is_primary' => true]);

        $response = $this->actingAs($this->admin())->get(route('admin.students.export', ['class' => $a->id]))->assertOk();
        $rows = SimpleExcelReader::create($response->baseResponse->getFile()->getPathname(), 'xlsx')->noHeaderRow()->getRows()->all();

        $this->assertSame(['Admission no', 'Surname', 'First name'], array_slice($rows[0], 0, 3));
        $this->assertCount(2, $rows, 'header plus only the JSS 1 student');
        $this->assertSame([$inA->admission_no, 'Yusuf', 'Zainab', '', 'Female', 'JSS 1'], array_slice($rows[1], 0, 6));
        $this->assertSame(['Mrs Yusuf', '08031234567'], [$rows[1][10], $rows[1][11]]);
    }

    public function test_export_is_for_administrators_only(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.students.export'))->assertForbidden();
    }
}
