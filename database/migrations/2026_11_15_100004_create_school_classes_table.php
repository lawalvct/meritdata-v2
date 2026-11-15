<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->string('name', 50)->unique();
            $table->unsignedTinyInteger('level')->default(0)->comment('Ordering within the school');
            $table->foreignId('next_class_id')->nullable()->comment('Default promotion target; null = graduating class')
                ->constrained('school_classes')->nullOnDelete();
            $table->foreignId('class_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assessment_scheme_id')->nullable()->comment('null = use the global default formula')
                ->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_classes');
    }
};
