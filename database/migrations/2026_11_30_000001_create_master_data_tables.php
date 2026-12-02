<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 9)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 10);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        // Data pribadi pegawai melengkapi profil publik yang dibuat pada Fase 2.
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('kind', 10)->default('guru');
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nuptk', 30)->nullable()->unique();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('employment_status', 50)->nullable();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 100);
            $table->unsignedTinyInteger('weekly_hours')->default(0);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 20)->nullable()->unique();
            $table->string('nisn', 10)->nullable()->unique();
            $table->string('name', 150)->index();
            $table->string('gender', 1);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->unsignedSmallInteger('entry_year')->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->string('status', 20)->default('aktif')->index();
            $table->string('status_note')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('name', 30);
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        // Satu baris per masa keanggotaan. left_at kosong berarti masih di kelas tersebut.
        Schema::create('student_class_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->date('joined_at');
            $table->date('left_at')->nullable();
            $table->timestamps();
            $table->index(['classroom_id', 'left_at']);
        });
    }

    public function down(): void
    {
        foreach (['student_class_histories', 'classrooms', 'students', 'subjects'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique(['nip']);
            $table->dropUnique(['nuptk']);
            $table->dropColumn(['kind', 'nip', 'nuptk', 'phone', 'address', 'employment_status']);
        });

        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
    }
};
