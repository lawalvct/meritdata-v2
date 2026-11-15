<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Score formulas (REBUILD_PLAN §6.1). The global default is settings `default_scheme_id`.
     */
    public function up(): void
    {
        Schema::create('assessment_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->json('components')->comment('[{key: ca1|ca2|ca3|exam, label, max, weight}], weights add up to 100');
            $table->json('term_weights')->comment('3rd-term cumulative weights, e.g. {"1":1,"2":1,"3":1}');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_schemes');
    }
};
