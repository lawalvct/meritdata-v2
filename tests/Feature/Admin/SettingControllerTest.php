<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSchool;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use InteractsWithSchool, RefreshDatabase;

    public function test_saved_settings_replace_the_defaults_everywhere(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), [
                'name' => 'Merit Datalight College',
                'short_name' => 'MDC',
                'motto' => 'Knowledge and character',
                'address' => '1 School Road, Badagry',
                'email' => 'office@example.com',
                'phones' => '0801 000 0000,  0802 000 0000 ,',
                'admission_prefix' => 'mdc',
                'promotion_pass_mark' => '45',
                'show_position' => '0',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'School settings saved.');

        $this->assertSame(['0801 000 0000', '0802 000 0000'], Setting::cached()['phones']);
        $this->assertSame('MDC', config('school.admission_prefix'));
        $this->assertFalse(config('school.show_position'));
        $this->assertEquals(45, config('school.promotion_pass_mark'));

        $this->get(route('site.home'))->assertSee('Merit Datalight College')->assertSee('Knowledge and character');
    }

    public function test_admission_prefix_must_be_letters_and_numbers(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.update'), [
                'name' => 'School', 'short_name' => 'S', 'admission_prefix' => 'MS/DL', 'promotion_pass_mark' => 40,
            ])
            ->assertSessionHasErrors(['admission_prefix' => 'Use letters and numbers only, e.g. MSDL.']);
    }
}
