<?php

namespace Tests\Feature\Admin;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class LoginSlipControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_slips_reset_pending_students_but_not_those_who_chose_their_own_password(): void
    {
        $this->activateTerm();
        $class = SchoolClass::factory()->create();
        $registrar = app(StudentRegistrar::class);
        ['student' => $pending, 'password' => $oldPassword] = $registrar->register(['first_name' => 'Pending', 'last_name' => 'Pupil', 'gender' => 'male', 'school_class_id' => $class->id]);
        ['student' => $settled] = $registrar->register(['first_name' => 'Settled', 'last_name' => 'Pupil', 'gender' => 'female', 'school_class_id' => $class->id]);
        $settled->user->forceFill(['password' => 'own-secret', 'must_change_password' => false])->save();

        $this->actingAs($this->admin())->get(route('admin.classes.slips.show', $class))
            ->assertOk()->assertSee('2 students in this class')->assertSee('1 student who');

        $response = $this->actingAs($this->admin())->post(route('admin.classes.slips.store', $class));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertFalse(Hash::check($oldPassword, $pending->user->fresh()->password));
        $this->assertTrue($pending->user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('own-secret', $settled->user->fresh()->password));
    }

    public function test_only_administrators_can_print_slips(): void
    {
        $class = SchoolClass::factory()->create();

        $this->actingAs(User::factory()->staff()->create())->post(route('admin.classes.slips.store', $class))->assertForbidden();
        $this->assertSame(0, Student::query()->count());
    }
}
