<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('term')->comment('1, 2 or 3. Logic uses this, never the id');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('next_term_begins_on')->nullable()->comment('Printed on the report card');
            $table->unsignedSmallInteger('days_opened')->nullable()->comment('No. of times school opened');
            $table->boolean('results_visible')->default(true)->comment('Master switch for the whole term');
            $table->timestamps();

            $table->unique(['academic_session_id', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms');
    }
};
