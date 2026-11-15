<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A suggested teacher and head remark for averages in [min_avg, max_avg].
 */
#[Fillable(['min_avg', 'max_avg', 'teacher_comment', 'head_comment'])]
class CommentBank extends Model
{
    protected $table = 'comment_bank';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_avg' => 'float',
            'max_avg' => 'float',
        ];
    }
}
