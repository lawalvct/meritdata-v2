<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * One account per role for local development (DatabaseSeeder runs it only in the
 * `local` environment). Every demo account uses the password "password".
 *
 * | Role    | Sign in with   |
 * |---------|----------------|
 * | Admin   | admin          |
 * | Staff   | STF/0001       |
 * | Student | MSDL/2026/0001 |
 * | Parent  | 08030000001    |
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Grace Okafor',
            'username' => 'admin',
            'email' => 'admin@meritdatalight.test',
            'phone' => '08030000010',
        ]);

        User::factory()->staff()->create([
            'name' => 'Tunde Bakare',
            'username' => 'STF/0001',
            'email' => 'tunde.bakare@meritdatalight.test',
            'phone' => '08030000020',
        ]);

        User::factory()->student()->create([
            'name' => 'Tolu Adebayo',
            'username' => 'MSDL/2026/0001',
        ]);

        User::factory()->parent()->create([
            'name' => 'Funmilayo Adebayo',
            'username' => '08030000001',
            'phone' => '08030000001',
        ]);
    }
}
