<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('token')->nullable();
            $table->string('status')->default('registered'); // registered | started | ended | locked
            $table->unsignedInteger('violation_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unique(['exam_id', 'student_id']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('exam_student'); }
};
