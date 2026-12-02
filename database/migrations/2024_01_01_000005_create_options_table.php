<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_correct')->default(false); // KUNCI: admin menandai benar/salah
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('options'); }
};
