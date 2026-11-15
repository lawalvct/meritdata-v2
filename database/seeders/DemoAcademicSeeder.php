<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AssessmentScheme;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Services\CurrentTerm;
use Illuminate\Database\Seeder;

/**
 * Local demo data: the old app's class list, a cleaned subject list, what each section offers,
 * two sessions with dated terms, and 2026/2027 1st Term set active. Real data arrives with
 * `php artisan legacy:import` (Phase 9).
 */
class DemoAcademicSeeder extends Seeder
{
    /**
     * @var array<string, string> code => name
     */
    private const SUBJECTS = [
        'ENG' => 'English Language', 'MTH' => 'Mathematics', 'BSC' => 'Basic Science', 'BTE' => 'Basic Technology',
        'SOS' => 'Social Studies', 'CVE' => 'Civic Education', 'CRS' => 'Christian Religious Studies',
        'IRS' => 'Islamic Religious Studies', 'YOR' => 'Yoruba', 'FRE' => 'French', 'CMP' => 'Computer Studies',
        'PHE' => 'Physical and Health Education', 'HEC' => 'Home Economics', 'AGR' => 'Agricultural Science',
        'BUS' => 'Business Studies', 'CCA' => 'Cultural and Creative Arts', 'SEC' => 'Security Education',
        'HIS' => 'History', 'QR' => 'Quantitative Reasoning', 'VR' => 'Verbal Reasoning', 'NUM' => 'Number Work',
        'LET' => 'Letter Work', 'HHB' => 'Health Habits', 'SHB' => 'Social Habits', 'RHY' => 'Rhymes and Poems',
        'HWR' => 'Handwriting', 'BIO' => 'Biology', 'CHM' => 'Chemistry', 'PHY' => 'Physics',
        'FMA' => 'Further Mathematics', 'ECO' => 'Economics', 'GOV' => 'Government', 'LIT' => 'Literature in English',
        'GEO' => 'Geography', 'ACC' => 'Financial Accounting', 'COM' => 'Commerce', 'MKT' => 'Marketing',
        'FNU' => 'Food and Nutrition',
    ];

    /**
     * Section => [classes, core subject codes, elective subject codes].
     *
     * @var array<string, array{0: list<string>, 1: list<string>, 2: list<string>}>
     */
    private const OFFER = [
        'Nursery' => [['KG 1', 'KG 2', 'Nur 1', 'Nur 2', 'Prep'], ['NUM', 'LET', 'HHB', 'SHB', 'RHY', 'HWR', 'CCA'], []],
        'Primary' => [['BASIC 1', 'BASIC 2', 'BASIC 3', 'BASIC 4', 'BASIC 5'], ['ENG', 'MTH', 'BSC', 'SOS', 'CVE', 'YOR', 'CMP', 'QR', 'VR', 'CCA', 'PHE', 'HEC', 'AGR', 'HWR', 'FRE'], ['CRS', 'IRS']],
        'Junior Secondary' => [['JSS 1', 'JSS 2', 'JSS 3'], ['ENG', 'MTH', 'BSC', 'BTE', 'SOS', 'CVE', 'YOR', 'FRE', 'CMP', 'PHE', 'HEC', 'AGR', 'BUS', 'CCA', 'SEC', 'HIS'], ['CRS', 'IRS']],
        'Senior Secondary' => [['SS 1', 'SS 2', 'SS 3'], ['ENG', 'MTH', 'CVE', 'CMP'], ['BIO', 'CHM', 'PHY', 'FMA', 'AGR', 'ECO', 'GOV', 'LIT', 'GEO', 'ACC', 'COM', 'MKT', 'FNU', 'CRS', 'IRS', 'YOR']],
    ];

    public function run(CurrentTerm $currentTerm): void
    {
        $subjects = collect(self::SUBJECTS)->map(
            fn (string $name, string $code): Subject => Subject::query()->firstOrCreate(['code' => $code], ['name' => $name]),
        );

        $teacher = User::query()->where('username', 'STF/0001')->first();
        $nurseryFormula = AssessmentScheme::query()->where('name', 'CA 40 / Exam 60')->first();

        $level = 0;
        $previous = null;

        foreach (self::OFFER as $sectionName => [$classNames, $core, $electives]) {
            $section = Section::query()->where('name', $sectionName)->firstOrFail();

            foreach ($classNames as $className) {
                $class = SchoolClass::query()->firstOrCreate(['name' => $className], [
                    'section_id' => $section->id,
                    'level' => ++$level,
                    'assessment_scheme_id' => $sectionName === 'Nursery' ? $nurseryFormula?->id : null,
                    'class_teacher_id' => $className === 'JSS 1' ? $teacher?->id : null,
                ]);

                $previous?->update(['next_class_id' => $class->id]);
                $previous = $class;

                foreach ([...$core, ...$electives] as $order => $code) {
                    ClassSubject::query()->firstOrCreate(
                        ['school_class_id' => $class->id, 'subject_id' => $subjects[$code]->id],
                        [
                            'is_elective' => in_array($code, $electives, true),
                            'sort_order' => $order + 1,
                            'teacher_id' => $code === 'MTH' && in_array($sectionName, ['Junior Secondary', 'Senior Secondary'], true) ? $teacher?->id : null,
                        ],
                    );
                }
            }
        }

        $this->session('2025/2026', 2025);
        $current = $this->session('2026/2027', 2026);

        $currentTerm->activate($current->terms()->where('term', 1)->firstOrFail());
    }

    private function session(string $name, int $year): AcademicSession
    {
        $session = AcademicSession::query()->firstOrCreate(['name' => $name], [
            'starts_on' => "{$year}-09-14",
            'ends_on' => ($year + 1).'-07-23',
        ]);

        $terms = [
            1 => ["{$year}-09-14", "{$year}-12-18", ($year + 1).'-01-11', 66],
            2 => [($year + 1).'-01-11', ($year + 1).'-04-09', ($year + 1).'-04-26', 62],
            3 => [($year + 1).'-04-26', ($year + 1).'-07-23', ($year + 1).'-09-13', 60],
        ];

        foreach ($terms as $number => [$starts, $ends, $next, $days]) {
            $session->terms()->firstOrCreate(['term' => $number], [
                'starts_on' => $starts,
                'ends_on' => $ends,
                'next_term_begins_on' => $next,
                'days_opened' => $days,
            ]);
        }

        return $session;
    }
}
