<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('staff_no', 30)->unique();
            $table->string('title', 20)->nullable();
            $table->enum('gender', ['male', 'female']);
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->date('date_joined')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable()->comment('Private disk');
            $table->text('guarantor_info')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
