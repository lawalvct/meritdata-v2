<?php

namespace Tests\Unit\Services;

use App\Services\ScoreFormula;
use PHPUnit\Framework\TestCase;

class ScoreFormulaTest extends TestCase
{
    /**
     * @param  array<string, array{0: int|float, 1: int|float}>  $slots  slot => [out of, weight]
     */
    private function formula(array $slots): ScoreFormula
    {
        return new ScoreFormula(array_map(
            fn (string $key): array => ['key' => $key, 'label' => strtoupper($key), 'max' => $slots[$key][0] ?? 0, 'weight' => $slots[$key][1] ?? 0],
            ScoreFormula::SLOTS,
        ));
    }

    public function test_exam_marked_out_of_100_is_scaled_to_its_weight(): void
    {
        $formula = $this->formula(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [100, 60]]);

        $this->assertSame(72.2, $formula->total(['ca1' => 15, 'ca2' => 14, 'exam' => 72]));
        $this->assertSame(43.2, $formula->weighted('exam', 72));
    }

    public function test_absent_component_counts_as_zero(): void
    {
        $formula = $this->formula(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]);

        $this->assertSame(26.0, $formula->total(['ca1' => 12, 'ca2' => 14, 'exam' => null], ['exam']));
    }

    public function test_absent_in_every_column_gives_zero_not_blank(): void
    {
        $formula = $this->formula(['ca1' => [40, 40], 'exam' => [60, 60]]);

        $this->assertSame(0.0, $formula->total([], ['ca1', 'exam']));
    }

    public function test_blank_column_counts_as_zero_once_another_has_a_score(): void
    {
        $formula = $this->formula(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]);

        $this->assertSame(30.0, $formula->total(['ca1' => 18, 'ca2' => '12', 'exam' => '']));
    }

    public function test_subject_with_every_column_blank_is_not_counted(): void
    {
        $formula = $this->formula(['ca1' => [20, 20], 'ca2' => [20, 20], 'exam' => [60, 60]]);

        $this->assertNull($formula->total(['ca1' => null, 'ca2' => '', 'exam' => null]));
    }

    public function test_zero_score_is_counted(): void
    {
        $formula = $this->formula(['ca1' => [40, 40], 'exam' => [60, 60]]);

        $this->assertSame(0.0, $formula->total(['ca1' => 0]));
    }

    public function test_disabled_slots_are_ignored(): void
    {
        $formula = $this->formula(['ca1' => [40, 40], 'ca2' => [20, 0], 'exam' => [60, 60]]);

        $this->assertSame(['ca1', 'exam'], array_column($formula->components(), 'key'));
        $this->assertSame(70.0, $formula->total(['ca1' => 30, 'ca2' => 20, 'exam' => 40]));
        $this->assertNull($formula->total(['ca2' => 20]));
    }

    public function test_valid_formula_has_no_problems(): void
    {
        $this->assertSame([], ScoreFormula::problems([
            ['key' => 'ca1', 'label' => '1st CA', 'max' => 20, 'weight' => 20],
            ['key' => 'ca2', 'label' => '2nd CA', 'max' => 20, 'weight' => 20],
            ['key' => 'ca3', 'label' => '', 'max' => 0, 'weight' => 0],
            ['key' => 'exam', 'label' => 'Exam', 'max' => 100, 'weight' => 60],
        ]));
    }

    public function test_weights_must_add_up_to_100(): void
    {
        $this->assertSame(
            ['The weights must add up to 100% (they add up to 90%).'],
            ScoreFormula::problems([
                ['key' => 'ca1', 'label' => 'CA', 'max' => 30, 'weight' => 30],
                ['key' => 'exam', 'label' => 'Exam', 'max' => 60, 'weight' => 60],
            ]),
        );
    }

    public function test_enabled_columns_need_a_label_and_an_out_of_value(): void
    {
        $this->assertSame(
            ['Give the CA1 column a label.', 'Enter what Exam is marked out of.'],
            ScoreFormula::problems([
                ['key' => 'ca1', 'label' => ' ', 'max' => 40, 'weight' => 40],
                ['key' => 'exam', 'label' => 'Exam', 'max' => 0, 'weight' => 60],
            ]),
        );
    }
}
