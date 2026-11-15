<?php

namespace App\Services;

/**
 * An admin-defined score formula (REBUILD_PLAN §6.1): up to four components in fixed slots
 * (ca1, ca2, ca3, exam), each typed "out of" `max` and worth `weight`% of the subject total.
 * A weight of 0 disables the slot. Framework-free so it can be unit tested on its own.
 */
final class ScoreFormula
{
    public const SLOTS = ['ca1', 'ca2', 'ca3', 'exam'];

    /**
     * @var list<array{key: string, label: string, max: float, weight: float}>
     */
    private array $enabled;

    /**
     * @param  iterable<array{key: string, label?: string|null, max?: int|float|string|null, weight?: int|float|string|null}>  $components
     */
    public function __construct(iterable $components)
    {
        $bySlot = [];

        foreach ($components as $component) {
            $bySlot[$component['key']] = $component;
        }

        $enabled = [];

        foreach (self::SLOTS as $slot) {
            $component = $bySlot[$slot] ?? null;

            if ($component === null || (float) ($component['weight'] ?? 0) <= 0 || (float) ($component['max'] ?? 0) <= 0) {
                continue;
            }

            $enabled[] = [
                'key' => $slot,
                'label' => (string) ($component['label'] ?? strtoupper($slot)),
                'max' => (float) $component['max'],
                'weight' => (float) $component['weight'],
            ];
        }

        $this->enabled = $enabled;
    }

    /**
     * Enabled components in slot order.
     *
     * @return list<array{key: string, label: string, max: float, weight: float}>
     */
    public function components(): array
    {
        return $this->enabled;
    }

    public function totalWeight(): float
    {
        return array_sum(array_column($this->enabled, 'weight'));
    }

    /**
     * Problems that stop the formula being saved; empty when it is valid.
     *
     * @param  iterable<array{key: string, label?: string|null, max?: int|float|string|null, weight?: int|float|string|null}>  $components
     * @return list<string>
     */
    public static function problems(iterable $components): array
    {
        $problems = [];
        $weight = 0.0;

        foreach ($components as $component) {
            $componentWeight = (float) ($component['weight'] ?? 0);

            if ($componentWeight <= 0) {
                continue;
            }

            $weight += $componentWeight;
            $name = trim((string) ($component['label'] ?? '')) ?: strtoupper($component['key']);

            if (trim((string) ($component['label'] ?? '')) === '') {
                $problems[] = "Give the {$name} column a label.";
            }

            if ((float) ($component['max'] ?? 0) <= 0) {
                $problems[] = "Enter what {$name} is marked out of.";
            }
        }

        if (abs($weight - 100) > 0.001) {
            $problems[] = 'The weights must add up to 100% (they add up to '.rtrim(rtrim(number_format($weight, 2), '0'), '.').'%).';
        }

        return $problems;
    }

    /**
     * One component's share of the subject total, e.g. 72 out of 100 worth 60% gives 43.2.
     */
    public function weighted(string $slot, int|float|null $raw): ?float
    {
        foreach ($this->enabled as $component) {
            if ($component['key'] === $slot) {
                return $raw === null ? null : round($raw / $component['max'] * $component['weight'], 2);
            }
        }

        return null;
    }

    /**
     * The subject total out of 100 (REBUILD_PLAN §6.3), or null when nothing has been entered.
     *
     * A component marked absent (ABS) counts as 0. A blank component counts as 0 once any other
     * component has a value or ABS; if every component is blank the subject is not counted at all.
     *
     * @param  array<string, int|float|string|null>  $raw  typed values by slot; null or '' = blank
     * @param  list<string>  $absent  slots marked ABS
     */
    public function total(array $raw, array $absent = []): ?float
    {
        $entered = false;
        $total = 0.0;

        foreach ($this->enabled as $component) {
            if (in_array($component['key'], $absent, true)) {
                $entered = true;

                continue;
            }

            $value = $raw[$component['key']] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $entered = true;
            $total += (float) $value / $component['max'] * $component['weight'];
        }

        return $entered ? round($total, 2) : null;
    }
}
