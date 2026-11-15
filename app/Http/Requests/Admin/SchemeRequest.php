<?php

namespace App\Http\Requests\Admin;

use App\Services\ScoreFormula;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A score formula from the form: four fixed slots (ca1, ca2, ca3, exam), each with a label,
 * "out of" and weight; weights must add up to 100 (REBUILD_PLAN §6.1).
 */
class SchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('assessment_schemes')->ignore($this->route('scheme'))],
            'components' => ['required', 'array:'.implode(',', ScoreFormula::SLOTS)],
            'components.*.label' => ['nullable', 'string', 'max:30'],
            'components.*.max' => ['nullable', 'numeric', 'between:0,1000'],
            'components.*.weight' => ['nullable', 'numeric', 'between:0,100'],
            'term_weights' => ['required', 'array:1,2,3'],
            'term_weights.*' => ['required', 'numeric', 'between:0,10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'components.*.max' => '"out of" value',
            'components.*.weight' => 'weight',
            'term_weights.*' => 'term weight',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach (ScoreFormula::problems($this->components()) as $problem) {
                    $validator->errors()->add('components', $problem);
                }

                if (array_sum($this->termWeights()) <= 0) {
                    $validator->errors()->add('term_weights', 'At least one term needs a weight above 0.');
                }
            },
        ];
    }

    /**
     * The four slots in order, ready to store. Disabled slots keep their label with weight 0.
     *
     * @return list<array{key: string, label: string, max: int|float, weight: int|float}>
     */
    public function components(): array
    {
        $input = (array) $this->input('components', []);

        return array_map(fn (string $slot): array => [
            'key' => $slot,
            'label' => trim((string) ($input[$slot]['label'] ?? '')),
            'max' => $this->number($input[$slot]['max'] ?? 0),
            'weight' => $this->number($input[$slot]['weight'] ?? 0),
        ], ScoreFormula::SLOTS);
    }

    /**
     * @return array{1: int|float, 2: int|float, 3: int|float}
     */
    public function termWeights(): array
    {
        $input = (array) $this->input('term_weights', []);

        return [
            '1' => $this->number($input['1'] ?? 1),
            '2' => $this->number($input['2'] ?? 1),
            '3' => $this->number($input['3'] ?? 1),
        ];
    }

    private function number(mixed $value): int|float
    {
        $number = (float) $value;

        return floor($number) === $number ? (int) $number : $number;
    }
}
