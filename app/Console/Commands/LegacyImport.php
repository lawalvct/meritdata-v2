<?php

namespace App\Console\Commands;

use App\Services\LegacyImporter;
use Database\Seeders\DirectorSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legacy:import {--force : Do not ask for confirmation} {--signatures= : Folder holding sec_sign.jpg and pry_sign.jpg}')]
#[Description('Import the old school database (connection "legacy") into this app. WIPES this app\'s school data first.')]
class LegacyImport extends Command
{
    public function handle(LegacyImporter $importer): int
    {
        $legacy = config('database.connections.legacy.database');

        $this->warn("This will DELETE all school data in '".config('database.connections.mysql.database')."' (students, staff, classes, scores, results…).");
        $this->warn("Enquiries are kept. It will then import from '{$legacy}', which is only read.");

        if (! $this->option('force') && ! $this->confirm('Continue?')) {
            return self::FAILURE;
        }

        $started = microtime(true);
        $result = $importer->run($this->option('signatures') ?: storage_path('app/private/legacy'));

        $this->call('db:seed', ['--class' => DirectorSeeder::class, '--force' => true]);

        $this->table(['What', 'How many'], collect($result['stats'])->map(fn (int $count, string $key): array => [str_replace('_', ' ', $key), $count])->values()->all());
        $this->info('Done in '.round(microtime(true) - $started).'s. Report: '.$importer->saveReport());
        $this->line('Next: open the report, then spot-check a few report cards against the old printed ones.');

        return self::SUCCESS;
    }
}
