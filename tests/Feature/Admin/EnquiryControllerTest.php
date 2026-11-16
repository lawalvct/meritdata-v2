<?php

namespace Tests\Feature\Admin;

use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_shows_new_enquiries_first_and_filters_handled_ones(): void
    {
        Enquiry::factory()->admission()->create(['name' => 'New Parent']);
        Enquiry::factory()->handled()->create(['name' => 'Old Contact']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.enquiries.index'))->assertOk()->assertSee('New Parent')->assertSee('Admission')->assertDontSee('Old Contact');
        $this->actingAs($admin)->get(route('admin.enquiries.index', ['show' => 'handled']))->assertSee('Old Contact')->assertDontSee('New Parent');
        $this->actingAs($admin)->get(route('admin.enquiries.index', ['show' => 'all']))->assertSee('Old Contact')->assertSee('New Parent');
    }

    public function test_marking_handled_toggles_back_and_forth(): void
    {
        $enquiry = Enquiry::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.enquiries.update', $enquiry))->assertSessionHas('status', 'Marked as handled.');
        $this->assertTrue($enquiry->fresh()->isHandled());

        $this->actingAs($admin)->put(route('admin.enquiries.update', $enquiry))->assertSessionHas('status', 'Moved back to new.');
        $this->assertFalse($enquiry->fresh()->isHandled());
    }

    public function test_dashboard_shows_the_new_enquiry_count(): void
    {
        Enquiry::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertSee('Open inbox (2)');
    }

    public function test_only_administrators_can_read_the_inbox(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.enquiries.index'))->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.enquiries.index'))->assertRedirect(route('login'));
    }
}
