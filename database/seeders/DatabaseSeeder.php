<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            SectionSeeder::class,
            SchemeSeeder::class,
            GradeSeeder::class,
            CommentBankSeeder::class,
            DirectorSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call([
                DemoUserSeeder::class,
                DemoAcademicSeeder::class,
                DemoPeopleSeeder::class,
                DemoScoresSeeder::class,
            ]);
        }
    }
}
