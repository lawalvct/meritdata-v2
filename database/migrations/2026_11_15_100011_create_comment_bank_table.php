<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suggested report remarks by average range; teachers and heads can edit them per student.
     */
    public function up(): void
    {
        Schema::create('comment_bank', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_avg', 5, 2);
            $table->decimal('max_avg', 5, 2);
            $table->string('teacher_comment');
            $table->string('head_comment');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_bank');
    }
};
