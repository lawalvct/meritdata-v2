<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per class per term, created when a term becomes active. Holds a COPY of the
     * formula and class teacher so past reports never change (REBUILD_PLAN §6.1, §7.3).
     */
    public function up(): void
    {
        Schema::create('class_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->json('scheme')->comment('Copy of the formula components used this term');
            $table->foreignId('class_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('results_visible')->default(true);
            $table->boolean('scores_locked')->default(false);
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();

            $table->unique(['term_id', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_terms');
    }
};
