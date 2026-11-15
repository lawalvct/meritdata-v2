<?php

namespace Tests\Unit\Services;

use App\Services\ScoreSheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScoreSheetParseTest extends TestCase
{
    /**
     * @return array<string, array{mixed, float|null, bool, bool}>
     */
    public static function cases(): array
    {
        return [
            'blank' => ['', null, false, false],
            'spaces' => ['   ', null, false, false],
            'null' => [null, null, false, false],
            'number' => ['15', 15.0, false, false],
            'decimal' => ['14.5', 14.5, false, false],
            'comma decimal' => ['14,5', 14.5, false, false],
            'zero is a score' => ['0', 0.0, false, false],
            'top mark' => ['20', 20.0, false, false],
            'ABS' => ['ABS', null, true, false],
            'abs lower' => ['abs', null, true, false],
            'a is enough' => ['a', null, true, false],
            'absent word' => ['Absent', null, true, false],
            'above max' => ['21', null, false, true],
            'negative' => ['-1', null, false, true],
            'words' => ['pass', null, false, true],
        ];
    }

    #[DataProvider('cases')]
    public function test_typed_values_are_read_as_number_abs_or_blank(mixed $raw, ?float $value, bool $absent, bool $error): void
    {
        $result = ScoreSheet::parse($raw, 20);

        $this->assertSame($value, $result['value']);
        $this->assertSame($absent, $result['absent']);
        $this->assertSame($error, $result['error'] !== null);
    }

    public function test_out_of_range_message_names_the_limit(): void
    {
        $this->assertSame('Must be between 0 and 20.', ScoreSheet::parse('25', 20)['error']);
        $this->assertSame('Must be between 0 and 12.5.', ScoreSheet::parse('13', 12.5)['error']);
    }
}
