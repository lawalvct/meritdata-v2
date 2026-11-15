<?php

namespace Tests\Feature\Services;

use App\Models\Setting;
use App\Models\Student;
use App\Services\AdmissionNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_number_of_the_year_starts_at_0001_with_the_settings_prefix(): void
    {
        Setting::put(['admission_prefix' => 'MDC']);

        $this->assertSame('MDC/2026/0001', app(AdmissionNumber::class)->next(2026));
    }

    public function test_sequence_continues_per_year_and_never_reuses_deleted_numbers(): void
    {
        Student::factory()->create(['admission_no' => 'MSDL/2026/0007']);
        Student::factory()->create(['admission_no' => 'MSDL/2025/0123']);
        Student::query()->where('admission_no', 'MSDL/2026/0007')->first()->delete();

        $this->assertSame('MSDL/2026/0008', app(AdmissionNumber::class)->next(2026));
        $this->assertSame('MSDL/2025/0124', app(AdmissionNumber::class)->next(2025));
        $this->assertSame('MSDL/2027/0001', app(AdmissionNumber::class)->next(2027));
    }
}
