<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grading scale. Rows with a section override the school-wide rows (section_id null) for that section.
     */
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->string('grade', 5);
            $table->string('remark', 50);
            $table->timestamps();

            $table->index(['section_id', 'min_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
