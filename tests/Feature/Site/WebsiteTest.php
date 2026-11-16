<?php

namespace Tests\Feature\Site;

use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return ['home' => ['site.home'], 'about' => ['site.about'], 'admissions' => ['site.admissions'], 'gallery' => ['site.gallery'], 'contact' => ['site.contact']];
    }

    #[DataProvider('pages')]
    public function test_every_page_renders_with_seo_tags_and_the_login_button(string $route): void
    {
        $this->get(route($route))->assertOk()
            ->assertSee('<link rel="canonical" href="'.route($route).'">', false)
            ->assertSee('property="og:title"', false)->assertSee('name="description"', false)
            ->assertSee('Student / Parent Login');
    }

    public function test_signed_in_visitors_see_a_portal_link_instead_of_login(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('site.about'))->assertSee('Go to portal')->assertDontSee('Student / Parent Login');
    }

    public function test_gallery_lists_the_images_in_the_gallery_folder(): void
    {
        $this->get(route('site.gallery'))->assertSee('images/gallery/', false);
    }

    public function test_admissions_form_offers_the_active_classes(): void
    {
        SchoolClass::factory()->create(['name' => 'JSS 1']);
        SchoolClass::factory()->inactive()->create(['name' => 'Old Class']);

        $this->get(route('site.admissions'))->assertSee('JSS 1')->assertDontSee('Old Class');
    }

    public function test_sitemap_lists_the_public_pages(): void
    {
        $this->get(route('site.sitemap'))->assertOk()->assertHeader('content-type', 'application/xml')
            ->assertSee(route('site.admissions'))->assertSee(route('site.contact'))->assertDontSee('/admin');
    }

    public function test_admission_enquiry_is_saved_and_emailed_to_the_school(): void
    {
        Mail::fake();

        $this->post(route('site.enquiries.store'), [
            'type' => 'admission', 'name' => 'Funmi Ade', 'phone' => '+234 803 123 4567', 'email' => 'funmi@example.com',
            'child_name' => 'Tolu', 'class_sought' => 'JSS 1', 'message' => 'Boarding available?',
        ])->assertRedirect(route('site.admissions').'#enquire')->assertSessionHas('status');

        $enquiry = Enquiry::query()->firstOrFail();
        $this->assertSame('08031234567', $enquiry->phone);
        $this->assertSame('admission', $enquiry->type);
        Mail::assertSent(EnquiryReceived::class, fn (EnquiryReceived $mail): bool => $mail->hasTo(config('school.email')) && $mail->hasReplyTo('funmi@example.com'));
    }

    public function test_contact_message_needs_a_name_phone_and_message(): void
    {
        $this->post(route('site.enquiries.store'), ['type' => 'contact'])
            ->assertSessionHasErrors(['name', 'phone', 'message']);
        $this->post(route('site.enquiries.store'), ['type' => 'admission', 'name' => 'A', 'phone' => '08031234567'])
            ->assertSessionHasErrors(['child_name', 'class_sought']);
        $this->post(route('site.enquiries.store'), ['type' => 'contact', 'name' => 'A', 'phone' => '123', 'message' => 'Hi'])
            ->assertSessionHasErrors('phone');

        $this->assertSame(0, Enquiry::query()->count());
    }

    public function test_filled_honeypot_saves_nothing_but_looks_successful(): void
    {
        Mail::fake();

        $this->post(route('site.enquiries.store'), ['type' => 'contact', 'name' => 'Bot', 'phone' => '08031234567', 'message' => 'Buy now', 'website' => 'http://spam.example'])
            ->assertRedirect()->assertSessionHas('status')->assertSessionHasNoErrors();

        $this->assertSame(0, Enquiry::query()->count());
        Mail::assertNothingSent();
    }

    public function test_a_mail_failure_never_loses_the_enquiry(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));

        $this->post(route('site.enquiries.store'), ['type' => 'contact', 'name' => 'A', 'phone' => '08031234567', 'message' => 'Hello'])
            ->assertSessionHas('status')->assertSessionHasNoErrors();

        $this->assertSame(1, Enquiry::query()->count());
    }

    public function test_enquiry_form_is_throttled(): void
    {
        RateLimiter::clear('x');
        $payload = ['type' => 'contact', 'name' => 'A', 'phone' => '08031234567', 'message' => 'Hello'];

        foreach (range(1, 5) as $i) {
            $this->post(route('site.enquiries.store'), $payload)->assertRedirect();
        }

        $this->post(route('site.enquiries.store'), $payload)->assertStatus(429);
        $this->assertSame(5, Enquiry::query()->count());
    }
}
