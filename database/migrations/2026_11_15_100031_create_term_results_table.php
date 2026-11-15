<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The report-card header, one row per student × term. Phase 4 fills attendance and the teacher's
     * remark; the compiler (Phase 5) fills the totals, average and position.
     */
    public function up(): void
    {
        Schema::create('term_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('subjects_counted')->default(0);
            $table->decimal('total', 7, 2)->default(0);
            $table->decimal('average', 5, 2)->default(0);
            $table->unsignedSmallInteger('position')->nullable();
            $table->unsignedSmallInteger('class_size')->default(0);
            $table->decimal('cumulative_average', 5, 2)->nullable();
            $table->boolean('is_provisional')->default(false);
            $table->unsignedSmallInteger('times_present')->nullable();
            $table->string('teacher_remark')->nullable();
            $table->string('head_remark')->nullable();
            $table->timestamps();

            $table->unique(['term_id', 'student_id']);
            $table->index(['term_id', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_results');
    }
};
