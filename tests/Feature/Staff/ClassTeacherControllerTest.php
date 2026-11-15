<?php

namespace Tests\Feature\Staff;

use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TermResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class ClassTeacherControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    private User $teacher;

    private SchoolClass $class;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultScheme();
        $term = $this->activateTerm();
        $term->update(['days_opened' => 60]);
        $this->teacher = User::factory()->staff()->create();
        $this->class = SchoolClass::factory()->create(['class_teacher_id' => $this->teacher->id]);
        $this->student = Student::factory()->create();
        Enrollment::factory()->create(['student_id' => $this->student->id, 'academic_session_id' => config('school.active_session_id'), 'school_class_id' => $this->class->id]);
    }

    public function test_class_teacher_saves_attendance_and_remarks(): void
    {
        $this->actingAs($this->teacher)->get(route('staff.my-class.edit'))->assertOk()->assertSee($this->student->full_name)->assertSee('60 days');

        $this->actingAs($this->teacher)->put(route('staff.my-class.update'), [
            'class' => $this->class->id,
            'rows' => [$this->student->id => ['times_present' => '55', 'teacher_remark' => ' Good work. ']],
        ])->assertRedirect(route('staff.my-class.edit', ['class' => $this->class->id]))->assertSessionHas('status');

        $result = TermResult::query()->firstOrFail();
        $this->assertSame(55, $result->times_present);
        $this->assertSame('Good work.', $result->teacher_remark);
        $this->assertSame($this->class->id, $result->school_class_id);
    }

    public function test_attendance_cannot_exceed_the_days_school_opened(): void
    {
        $this->actingAs($this->teacher)->put(route('staff.my-class.update'), [
            'class' => $this->class->id, 'rows' => [$this->student->id => ['times_present' => '61']],
        ])->assertSessionHasErrors(["rows.{$this->student->id}.times_present" => 'Cannot be more than the days school opened (60).']);

        $this->assertSame(0, TermResult::query()->count());
    }

    public function test_a_teacher_cannot_record_for_a_class_they_do_not_teach(): void
    {
        $other = SchoolClass::factory()->create();

        $this->actingAs($this->teacher)->put(route('staff.my-class.update'), ['class' => $other->id, 'rows' => []])->assertForbidden();
    }

    public function test_staff_who_teach_no_class_see_an_explanation(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('staff.my-class.edit'))->assertOk()->assertSee('not a class teacher yet');
    }

    public function test_admin_can_open_any_class(): void
    {
        $this->actingAs($this->admin())->get(route('staff.my-class.edit', ['class' => $this->class->id]))->assertOk()->assertSee($this->student->full_name);
    }
}
