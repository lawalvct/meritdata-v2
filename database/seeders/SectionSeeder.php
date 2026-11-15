<?php

namespace Database\Seeders;

use App\Models\Section;
use Illuminate\Database\Seeder;

/**
 * The four sections, with the school names the old reports printed for them.
 */
class SectionSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            ['name' => 'Nursery', 'report_school_name' => 'Merit Datalight Nursery/Primary School', 'head_title' => 'Head Teacher'],
            ['name' => 'Primary', 'report_school_name' => 'Merit Datalight Nursery/Primary School', 'head_title' => 'Head Teacher'],
            ['name' => 'Junior Secondary', 'report_school_name' => 'MERIT DATALIGHT COLLEGE', 'head_title' => 'Principal'],
            ['name' => 'Senior Secondary', 'report_school_name' => 'MERIT DATALIGHT COLLEGE', 'head_title' => 'Principal'],
        ];

        foreach ($sections as $order => $section) {
            Section::query()->firstOrCreate(
                ['name' => $section['name']],
                [...$section, 'sort_order' => $order + 1],
            );
        }
    }
}
