<?php

namespace App\View\Components;

use App\Models\Term;
use App\Services\CurrentTerm;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The active term in the top bar, e.g. "2026/27 · 1st Term". Admins without one get a prompt to set it.
 */
class TermBadge extends Component
{
    public ?Term $term;

    public bool $canManage;

    public function __construct(CurrentTerm $currentTerm)
    {
        $this->term = $currentTerm->term();
        $this->canManage = (bool) auth()->user()?->isAdministrator();
    }

    /**
     * "2026/2027" → "2026/27" to save space on phones.
     */
    public function shortSession(): string
    {
        return preg_replace('/^(\d{4})\/\d{2}(\d{2})$/', '$1/$2', $this->term->academicSession->name) ?? $this->term->academicSession->name;
    }

    public function shouldRender(): bool
    {
        return $this->term !== null || $this->canManage;
    }

    public function render(): View
    {
        return view('components.term-badge');
    }
}
