<?php

namespace Tests\Concerns;

use App\Models\AcademicSession;
use App\Models\AssessmentScheme;
use App\Models\Setting;
use App\Models\Term;
use App\Models\User;
use App\Services\CurrentTerm;

/**
 * Shared set-up for tests that need a default formula, a session or an active term.
 */
trait InteractsWithSchool
{
    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * Create a formula and make it the school default.
     *
     * @param  array<string, array{0: int|float, 1: int|float}>  $slots  slot => [out of, weight]
     */
    protected function defaultScheme(array $slots = ['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]): AssessmentScheme
    {
        $scheme = AssessmentScheme::factory()->withSlots($slots)->create(['name' => 'Default formula']);
        Setting::put(['default_scheme_id' => $scheme->id]);

        return $scheme;
    }

    /**
     * Create a session with three terms.
     */
    protected function academicSession(string $name = '2026/2027'): AcademicSession
    {
        return AcademicSession::factory()->withTerms()->create(['name' => $name]);
    }

    /**
     * Activate a term of the given session (a new 2026/2027 by default).
     */
    protected function activateTerm(int $number = 1, ?AcademicSession $session = null): Term
    {
        $session ??= $this->academicSession();
        $term = $session->terms()->where('term', $number)->firstOrFail();

        app(CurrentTerm::class)->activate($term);

        return $term;
    }
}
