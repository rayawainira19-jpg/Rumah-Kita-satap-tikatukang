<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('per_exam'); // per_exam | per_student
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('max_usage')->default(0); // 0 = unlimited
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_to')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('exam_tokens'); }
};
