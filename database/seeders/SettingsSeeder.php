<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Copies the school details from config/school.php into `settings`, so admins edit them in the app.
 * Keys that already have a saved value are left alone.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $keys = ['name', 'short_name', 'motto', 'address', 'email', 'phones', 'admission_prefix', 'show_position', 'promotion_pass_mark'];

        $missing = collect($keys)
            ->reject(fn (string $key): bool => Setting::query()->where('key', $key)->exists())
            ->mapWithKeys(fn (string $key): array => [$key => config("school.{$key}")])
            ->all();

        if ($missing !== []) {
            Setting::put($missing);
        }
    }
}
