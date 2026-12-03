<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\ClassSubject;
use App\Models\ClassTerm;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return ['name' => 'Tunde Bakare', 'staff_no' => 'STF/0007', 'role' => 'staff', 'gender' => 'male', 'phone' => '0803 123 4567', ...$overrides];
    }

    public function test_adding_staff_creates_a_login_with_a_temporary_password(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.staff.store'), $this->payload())->assertRedirect();

        $staff = Staff::query()->firstOrFail();
        $this->assertSame('STF/0007', $staff->user->username);
        $this->assertSame('08031234567', $staff->user->phone);
        $this->assertSame(Role::Staff, $staff->user->role);
        $this->assertTrue($staff->user->must_change_password);

        preg_match('/temporary password: (\S+) /', session('status'), $match);
        $this->assertTrue(Hash::check($match[1], $staff->user->password));
    }

    public function test_admin_cannot_create_a_director_or_admin_but_a_director_can(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.staff.store'), $this->payload(['role' => 'director']))
            ->assertSessionHasErrors('role');

        $this->actingAs(User::factory()->director()->create())
            ->post(route('admin.staff.store'), $this->payload(['role' => 'admin']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Role::Admin, Staff::query()->firstOrFail()->user->role);
    }

    public function test_admin_cannot_edit_or_reset_a_director(): void
    {
        $director = Staff::factory()->create(['user_id' => User::factory()->director()]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.staff.password', $director))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.staff.update', $director), $this->payload())->assertForbidden();
    }

    public function test_deactivating_staff_blocks_their_login(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.staff.update', $staff), $this->payload([
            'name' => $staff->user->name, 'staff_no' => $staff->staff_no, 'gender' => $staff->gender, 'phone' => null, 'is_active' => '0',
        ]))->assertRedirect(route('admin.staff.edit', $staff));

        $this->assertFalse($staff->user->fresh()->is_active);
    }

    public function test_admin_uploads_and_removes_a_staff_signature_on_the_private_disk(): void
    {
        Storage::fake('local');
        $staff = Staff::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.staff.signature.update', $staff), ['signature' => UploadedFile::fake()->image('sig.png', 1200, 400)])
            ->assertSessionHas('status');

        $path = $staff->fresh()->signature_path;
        $this->assertStringStartsWith('signatures/', $path);
        Storage::disk('local')->assertExists($path);

        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertLessThanOrEqual(600, $width);
        $this->assertLessThanOrEqual(200, $height);

        $this->actingAs($admin)->delete(route('admin.staff.signature.destroy', $staff));
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($staff->fresh()->signature_path);
    }

    public function test_replacing_a_signature_deletes_the_old_file(): void
    {
        Storage::fake('local');
        $staff = Staff::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.staff.signature.update', $staff), ['signature' => UploadedFile::fake()->image('a.png')]);
        $first = $staff->fresh()->signature_path;
        $this->actingAs($admin)->put(route('admin.staff.signature.update', $staff), ['signature' => UploadedFile::fake()->image('b.png')]);

        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($staff->fresh()->signature_path);
    }

    public function test_staff_member_draws_their_own_signature_on_the_profile(): void
    {
        Storage::fake('local');
        $staff = Staff::factory()->create();
        $png = 'data:image/png;base64,'.base64_encode((string) file_get_contents(__DIR__.'/../../Fixtures/pixel.png'));

        $this->actingAs($staff->user)->put(route('profile.signature.update'), ['signature_data' => $png])
            ->assertSessionHas('status', 'Your signature has been saved.');

        Storage::disk('local')->assertExists($staff->fresh()->signature_path);
        $this->actingAs($staff->user)->get(route('profile.edit'))->assertSee('data:image/png;base64', false);
    }

    public function test_garbage_drawing_data_is_rejected(): void
    {
        Storage::fake('local');
        $staff = Staff::factory()->create();

        $this->actingAs($staff->user)->put(route('profile.signature.update'), ['signature_data' => 'data:image/png;base64,AAAA'])
            ->assertSessionHasErrors('signature_data');
    }

    public function test_non_staff_have_no_signature_to_manage(): void
    {
        $this->actingAs(User::factory()->student()->create())->put(route('profile.signature.update'), ['signature_data' => 'x'])->assertForbidden();
    }

    public function test_staff_pages_render(): void
    {
        $staff = Staff::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk()->assertSee($staff->staff_no);
        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.staff.edit', $staff))->assertOk();
    }

    public function test_staff_list_offers_login_pdfs_for_active_accounts_the_admin_manages(): void
    {
        $staff = Staff::factory()->create();
        $inactive = Staff::factory()->for(User::factory()->staff()->state(['is_active' => false]))->create();
        $director = Staff::factory()->for(User::factory()->director())->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSeeHtml('href="'.route('admin.staff.slips.show', $staff).'"')
            ->assertDontSeeHtml('href="'.route('admin.staff.slips.show', $inactive).'"')
            ->assertDontSeeHtml('href="'.route('admin.staff.slips.show', $director).'"');
    }

    public function test_staff_login_slip_confirmation_shows_the_actual_username_without_changing_the_password(): void
    {
        $staff = Staff::factory()->for(User::factory()->staff()->state(['username' => 'legacy-teacher']))->create();
        $password = $staff->user->password;

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.staff.slips.show', $staff))
            ->assertOk()
            ->assertSee('legacy-teacher')
            ->assertSee('replaces the current password')
            ->assertSeeHtml('action="'.route('admin.staff.slips.store', $staff).'"');

        $this->assertSame($password, $staff->user->fresh()->password);
    }

    public function test_an_admin_can_generate_a_staff_login_pdf_with_a_new_temporary_password(): void
    {
        $staff = Staff::factory()->create(['staff_no' => 'STF/0007']);
        $otherStaff = Staff::factory()->create();
        $oldPassword = $staff->user->password;
        $otherPassword = $otherStaff->user->password;

        $response = $this->actingAs(User::factory()->admin()->create())->post(route('admin.staff.slips.store', $staff))
            ->assertOk()
            ->assertDownload('staff-login-stf0007.pdf')
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $account = $staff->user->fresh();
        $this->assertNotSame($oldPassword, $account->password);
        $this->assertTrue($account->must_change_password);
        $this->assertNull($account->remember_token);
        $this->assertSame($otherPassword, $otherStaff->user->fresh()->password);
        $response->assertSessionMissing('status');
    }

    public function test_a_failed_login_pdf_keeps_the_existing_password(): void
    {
        $staff = Staff::factory()->create();
        $password = $staff->user->password;
        View::composer('pdf.staff-login-slip', static function (): void {
            throw new RuntimeException('Unable to render login slip.');
        });

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.staff.slips.store', $staff))->assertServerError();

        $this->assertSame($password, $staff->user->fresh()->password);
        $this->assertFalse($staff->user->fresh()->must_change_password);
    }

    #[TestWith([Role::Admin])]
    #[TestWith([Role::Director])]
    public function test_an_admin_cannot_issue_a_login_pdf_for_another_administrator(Role $role): void
    {
        $staff = Staff::factory()->for(User::factory()->role($role))->create();
        $password = $staff->user->password;

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.staff.slips.show', $staff))->assertForbidden();
        $this->post(route('admin.staff.slips.store', $staff))->assertForbidden();

        $this->assertSame($password, $staff->user->fresh()->password);
    }

    public function test_staff_cannot_generate_login_pdfs(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs($staff->user)->post(route('admin.staff.slips.store', $staff))->assertForbidden();
    }

    public function test_an_inactive_account_cannot_receive_a_temporary_password_pdf(): void
    {
        $staff = Staff::factory()->for(User::factory()->staff()->state(['is_active' => false]))->create();
        $password = $staff->user->password;

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.staff.slips.store', $staff))->assertConflict();

        $this->assertSame($password, $staff->user->fresh()->password);
    }

    public function test_the_staff_list_offers_deletion_only_for_unused_accounts_the_admin_manages(): void
    {
        $unused = Staff::factory()->create();
        $teacher = Staff::factory()->create();
        SchoolClass::factory()->create(['class_teacher_id' => $teacher->user_id]);
        $director = Staff::factory()->for(User::factory()->director())->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.staff.index'))->assertOk()
            ->assertSeeHtml('action="'.route('admin.staff.destroy', $unused).'"')
            ->assertDontSeeHtml('action="'.route('admin.staff.destroy', $teacher).'"')
            ->assertDontSeeHtml('action="'.route('admin.staff.destroy', $director).'"');
    }

    public function test_an_admin_can_delete_an_unused_staff_member_and_their_login(): void
    {
        $staff = Staff::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('admin.staff.destroy', $staff))
            ->assertRedirect(route('admin.staff.index'))->assertSessionHas('status');

        $this->assertSoftDeleted($staff);
        $this->assertSoftDeleted('users', ['id' => $staff->user_id]);
        $this->get(route('admin.staff.edit', $staff))->assertNotFound();
    }

    #[TestWith(['class'])]
    #[TestWith(['subject'])]
    #[TestWith(['past term'])]
    #[TestWith(['entered_by'])]
    #[TestWith(['updated_by'])]
    public function test_staff_with_assignments_or_score_history_cannot_be_deleted(string $link): void
    {
        $staff = Staff::factory()->create();
        $class = SchoolClass::factory()->create();
        $term = Term::factory()->create();
        $subject = Subject::factory()->create();

        match ($link) {
            'class' => $class->update(['class_teacher_id' => $staff->user_id]),
            'subject' => ClassSubject::query()->create(['school_class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $staff->user_id]),
            'past term' => ClassTerm::query()->create(['school_class_id' => $class->id, 'term_id' => $term->id, 'class_teacher_id' => $staff->user_id, 'scheme' => []]),
            'entered_by', 'updated_by' => Score::factory()->create([
                'school_class_id' => $class->id, 'term_id' => $term->id, 'subject_id' => $subject->id,
                'student_id' => Student::factory(), $link => $staff->user_id,
            ]),
        };

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.staff.destroy', $staff))
            ->assertRedirect(route('admin.staff.index'))->assertSessionHas('error');

        $this->assertNotSoftDeleted($staff);
        $this->assertNotSoftDeleted('users', ['id' => $staff->user_id]);
    }

    public function test_admins_cannot_delete_alternative_admins_or_directors(): void
    {
        $otherAdmin = Staff::factory()->for(User::factory()->admin())->create();
        $director = Staff::factory()->for(User::factory()->director())->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('admin.staff.destroy', $otherAdmin))->assertForbidden();
        $this->delete(route('admin.staff.destroy', $director))->assertForbidden();

        $this->assertNotSoftDeleted($otherAdmin);
        $this->assertNotSoftDeleted($director);
    }

    public function test_a_director_cannot_delete_their_own_staff_account(): void
    {
        $director = Staff::factory()->for(User::factory()->director())->create();

        $this->actingAs($director->user)->delete(route('admin.staff.destroy', $director))->assertForbidden();

        $this->assertNotSoftDeleted($director);
    }

    public function test_a_director_can_delete_an_unused_admin_account(): void
    {
        $admin = Staff::factory()->for(User::factory()->admin())->create();

        $this->actingAs(User::factory()->director()->create())->delete(route('admin.staff.destroy', $admin))
            ->assertRedirect(route('admin.staff.index'))->assertSessionHas('status');

        $this->assertSoftDeleted($admin);
        $this->assertSoftDeleted('users', ['id' => $admin->user_id]);
    }
}
