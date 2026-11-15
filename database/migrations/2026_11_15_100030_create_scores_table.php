<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One flat row per student × subject × term (REBUILD_PLAN §7.3).
     */
    public function up(): void
    {
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained()->restrictOnDelete()->comment('Class at the time of the exam');
            $table->decimal('ca1', 7, 2)->nullable()->comment('Raw value as typed; null = blank');
            $table->decimal('ca2', 7, 2)->nullable();
            $table->decimal('ca3', 7, 2)->nullable();
            $table->decimal('exam', 7, 2)->nullable();
            $table->json('absent')->nullable()->comment('Components marked ABS, e.g. ["exam"]');
            $table->decimal('total', 5, 2)->nullable()->comment('Weighted, out of 100; null = nothing entered');
            $table->unsignedSmallInteger('position')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['term_id', 'student_id', 'subject_id']);
            $table->index(['term_id', 'school_class_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scores');
    }
};
