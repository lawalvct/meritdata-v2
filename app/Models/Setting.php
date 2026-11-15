<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * School settings as key/value rows (REBUILD_PLAN §7.2), cached forever and laid over the
 * defaults in `config/school.php`, so the rest of the app just reads `config('school.*')`.
 *
 * Keys: name, short_name, motto, address, email, phones, logo, stamp, admission_prefix,
 * show_position, promotion_pass_mark, active_session_id, active_term_id, default_scheme_id.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CACHE_KEY = 'school.settings';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /**
     * All stored settings, keyed by name.
     *
     * @return array<string, mixed>
     */
    public static function cached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => static::query()->pluck('value', 'key')->all());
    }

    /**
     * Save several settings at once and refresh `config('school.*')` for the current request.
     *
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        Cache::forget(self::CACHE_KEY);
        static::applyToConfig();
    }

    /**
     * Lay the stored settings over the config defaults.
     */
    public static function applyToConfig(): void
    {
        config(['school' => array_replace(config('school', []), static::cached())]);
    }
}
