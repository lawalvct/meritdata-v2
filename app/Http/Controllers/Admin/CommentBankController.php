<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommentBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Suggested report remarks by average range (REBUILD_PLAN §6.4). Teachers and heads can still
 * edit each student's remark.
 */
class CommentBankController extends Controller
{
    public function edit(): View
    {
        return view('admin.comments.edit', [
            'comments' => CommentBank::query()->orderByDesc('min_avg')->get(['min_avg', 'max_avg', 'teacher_comment', 'head_comment']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(
            [
                'rows' => ['nullable', 'array', 'max:30'],
                'rows.*.min_avg' => ['required', 'numeric', 'between:0,100'],
                'rows.*.max_avg' => ['required', 'numeric', 'between:0,100', 'gte:rows.*.min_avg'],
                'rows.*.teacher_comment' => ['required', 'string', 'max:255'],
                'rows.*.head_comment' => ['required', 'string', 'max:255'],
            ],
            ['rows.*.max_avg.gte' => 'Each "to" average must be at least its "from" average.'],
        );

        DB::transaction(function () use ($request): void {
            CommentBank::query()->delete();

            foreach ($request->input('rows', []) as $row) {
                CommentBank::query()->create([
                    'min_avg' => $row['min_avg'],
                    'max_avg' => $row['max_avg'],
                    'teacher_comment' => trim($row['teacher_comment']),
                    'head_comment' => trim($row['head_comment']),
                ]);
            }
        });

        return redirect()->route('admin.settings.comments.edit')->with('status', 'Comment bank saved.');
    }
}
