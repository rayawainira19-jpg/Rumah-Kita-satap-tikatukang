<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->date('opens_at');
            $table->date('closes_at');
            $table->date('announce_at')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->json('paths');
            $table->text('info')->nullable();
            $table->text('requirements')->nullable();
            $table->boolean('is_open')->default(false);
            $table->boolean('results_published')->default(false);
            $table->timestamps();
        });

        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_period_id')->constrained()->restrictOnDelete();
            $table->string('registration_number', 20)->unique();
            $table->string('path', 20);
            $table->string('name', 150);
            $table->string('gender', 1);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->string('nisn', 10)->nullable();
            $table->text('address');
            $table->string('previous_school', 150);
            $table->string('parent_name', 150);
            $table->string('parent_phone', 20);
            $table->timestamp('consent_at');
            $table->string('status', 20)->default('menunggu')->index();
            $table->string('note', 500)->nullable();
            $table->json('checked_documents')->nullable();
            $table->foreignId('student_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
        Schema::dropIfExists('admission_periods');
    }
};
