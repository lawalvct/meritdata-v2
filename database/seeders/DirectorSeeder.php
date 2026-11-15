<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first Director account (config `school.director`). Safe to re-run:
 * an existing account with the same username is left untouched.
 */
class DirectorSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('school.director');

        if (User::withTrashed()->where('username', $config['username'])->exists()) {
            $this->command?->info("Director account '{$config['username']}' already exists; left unchanged.");

            return;
        }

        $password = $config['password'] ?: Str::password(12, symbols: false);

        User::create([
            'name' => $config['name'],
            'username' => $config['username'],
            'email' => $config['email'] ?: null,
            'password' => $password,
            'role' => Role::Director,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->command?->info("Director account '{$config['username']}' created. It must change its password at first sign-in.");

        if (! $config['password']) {
            $this->command?->warn("Temporary password (shown once): {$password}");
        }
    }
}
