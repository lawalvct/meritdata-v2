<?php

namespace Tests\Feature\Admin;

use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('images/branding'));
        parent::tearDown();
    }

    public function test_stamp_is_stored_privately_and_can_be_removed(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.branding.update'), ['stamp' => UploadedFile::fake()->image('stamp.png', 900, 900)])
            ->assertSessionHas('status', 'Branding saved.');

        $path = config('school.stamp');
        Storage::disk('local')->assertExists($path);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertSee('Current stamp');

        $this->actingAs($admin)->delete(route('admin.settings.branding.stamp.destroy'));
        Storage::disk('local')->assertMissing($path);
        $this->assertNull(config('school.stamp'));
    }

    public function test_new_logo_replaces_the_old_one_across_the_site(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.branding.update'), ['logo' => UploadedFile::fake()->image('logo.png', 900, 900)]);

        $logo = config('school.logo');
        $this->assertStringStartsWith('images/branding/logo-', $logo);
        $this->assertFileExists(public_path($logo));
        $this->get(route('site.home'))->assertSee($logo, false);
        $this->assertFileExists(public_path('images/logo.png'));
    }

    public function test_uploading_nothing_is_an_error(): void
    {
        $this->actingAs(User::factory()->admin()->create())->put(route('admin.settings.branding.update'), [])->assertSessionHas('error');
    }

    public function test_head_signature_is_saved_for_a_section(): void
    {
        Storage::fake('local');
        $section = Section::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.sections.signature.update', $section), ['signature' => UploadedFile::fake()->image('head.png', 800, 300)]);

        Storage::disk('local')->assertExists($section->fresh()->head_signature_path);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.sections.edit', $section))->assertSee('Saved signature');
    }
}
