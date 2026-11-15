<?php

namespace App\Services;

use App\Models\SchoolClass;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelReader;

/**
 * Bulk student import from CSV (REBUILD_PLAN §5.3): parse and check every row for a preview,
 * then register the valid ones through StudentRegistrar.
 */
class StudentImporter
{
    public const COLUMNS = [
        'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'class',
        'guardian_name', 'guardian_phone', 'guardian_email', 'relationship', 'religion', 'address',
    ];

    public function __construct(private StudentRegistrar $registrar) {}

    /**
     * @return array{rows: list<array{line: int, data: array<string, mixed>, errors: list<string>}>, missing: list<string>}
     */
    public function preview(string $path, string $extension = 'csv'): array
    {
        $reader = SimpleExcelReader::create($path, $extension)
            ->formatHeadersUsing(fn (string $header): string => Str::snake(trim($header)));

        $missing = array_values(array_diff(['first_name', 'last_name', 'gender', 'class'], $reader->getHeaders() ?? []));

        if ($missing !== []) {
            return ['rows' => [], 'missing' => $missing];
        }

        $classes = SchoolClass::query()->active()->get()->keyBy(fn (SchoolClass $class): string => Str::lower(trim($class->name)));
        $rows = [];

        foreach ($reader->getRows() as $index => $row) {
            $row = array_map(fn ($value): mixed => is_string($value) ? trim($value) : $value, $row);

            if (collect($row)->filter(fn ($value): bool => $value !== null && $value !== '')->isEmpty()) {
                continue;
            }

            $rows[] = $this->check($index + 2, $row, $classes);
        }

        return ['rows' => $rows, 'missing' => []];
    }

    /**
     * Register the rows that passed their checks.
     *
     * @param  list<array{line: int, data: array<string, mixed>, errors: list<string>}>  $rows
     * @return array{imported: list<array{name: string, admission_no: string, class: string}>, skipped: int}
     */
    public function import(array $rows): array
    {
        $imported = [];
        $skipped = 0;

        foreach ($rows as $row) {
            if ($row['errors'] !== []) {
                $skipped++;

                continue;
            }

            ['student' => $student] = $this->registrar->register($row['data']);

            $imported[] = [
                'name' => $student->full_name,
                'admission_no' => $student->admission_no,
                'class' => $row['data']['class_name'],
            ];
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Collection<string, SchoolClass>  $classes
     * @return array{line: int, data: array<string, mixed>, errors: list<string>}
     */
    private function check(int $line, array $row, $classes): array
    {
        $class = $classes->get(Str::lower((string) ($row['class'] ?? '')));
        $birth = $this->date($row['date_of_birth'] ?? null);
        $phone = ($row['guardian_phone'] ?? '') !== '' ? StudentRegistrar::normalizePhone((string) $row['guardian_phone']) : null;

        $data = [
            'first_name' => $row['first_name'] ?? '',
            'middle_name' => ($row['middle_name'] ?? '') ?: null,
            'last_name' => $row['last_name'] ?? '',
            'gender' => Str::lower((string) ($row['gender'] ?? '')) === 'm' ? 'male' : (Str::lower((string) ($row['gender'] ?? '')) === 'f' ? 'female' : Str::lower((string) ($row['gender'] ?? ''))),
            'date_of_birth' => $birth?->toDateString(),
            'school_class_id' => $class?->id,
            'class_name' => $class?->name ?? (string) ($row['class'] ?? ''),
            'guardian_name' => ($row['guardian_name'] ?? '') ?: null,
            'guardian_phone' => $phone,
            'guardian_email' => ($row['guardian_email'] ?? '') ?: null,
            'relationship' => Str::lower((string) ($row['relationship'] ?? '')) ?: null,
            'religion' => ($row['religion'] ?? '') ?: null,
            'address' => ($row['address'] ?? '') ?: null,
        ];

        $validator = Validator::make($data, [
            'first_name' => ['required', 'max:100'],
            'last_name' => ['required', 'max:100'],
            'gender' => ['required', 'in:male,female'],
            'school_class_id' => ['required'],
            'guardian_name' => ['nullable', 'required_with:guardian_phone', 'max:255'],
            'guardian_phone' => ['nullable', 'digits_between:10,15'],
            'guardian_email' => ['nullable', 'email'],
            'relationship' => ['nullable', 'in:father,mother,guardian'],
        ], [
            'school_class_id.required' => 'Class "'.($row['class'] ?? '').'" was not found.',
            'gender.in' => 'Gender must be male, female (or M / F).',
            'guardian_name.required_with' => 'Parent name is needed when a parent phone is given.',
            'guardian_phone.digits_between' => 'Parent phone must be 10 to 15 digits.',
        ]);

        $errors = $validator->errors()->all();

        if (($row['date_of_birth'] ?? '') !== '' && $birth === null) {
            $errors[] = 'Date of birth is not a valid date (use YYYY-MM-DD or DD/MM/YYYY).';
        }

        return ['line' => $line, 'data' => $data, 'errors' => array_values($errors)];
    }

    private function date(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return Carbon::instance($date);
            }
        }

        return null;
    }
}
