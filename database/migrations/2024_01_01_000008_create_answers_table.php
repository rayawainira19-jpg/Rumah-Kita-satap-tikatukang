<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_student_id')->constrained('exam_student')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained()->nullOnDelete();
            $table->text('text_answer')->nullable();
            $table->boolean('flagged')->default(false);
            $table->timestamp('answered_at')->nullable();
            $table->boolean('synced')->default(true);
            $table->unique(['exam_student_id', 'question_id']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('answers'); }
};
