<?php

namespace App\Console\Commands;

use App\Models\Term;
use App\Services\CurrentTerm;
use App\Services\ResultCompiler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('results:compile {term? : Term id (defaults to the active term)} {class? : Class id (defaults to every class)}')]
#[Description('Recalculate totals, averages and positions for a term')]
class CompileResults extends Command
{
    public function handle(ResultCompiler $compiler, CurrentTerm $currentTerm): int
    {
        $term = $this->argument('term') ? Term::query()->find($this->argument('term')) : $currentTerm->term();

        if (! $term) {
            $this->error('No such term, and there is no active term.');

            return self::FAILURE;
        }

        $count = $compiler->compileTerm($term, $this->argument('class') ? (int) $this->argument('class') : null);

        $this->info("Compiled {$count} class(es) for {$term->label}.");

        return self::SUCCESS;
    }
}
