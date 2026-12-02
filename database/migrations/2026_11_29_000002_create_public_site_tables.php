<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            foreach (['school_name', 'npsn', 'accreditation', 'phone', 'email', 'headmaster_name', 'headmaster_photo', 'hero_photo'] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['address', 'headmaster_message', 'history', 'vision', 'mission', 'goals', 'organization', 'facilities'] as $column) {
                $table->text($column)->nullable();
            }
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title', 200);
            $table->string('slug')->unique();
            $table->string('category', 60)->nullable();
            $table->longText('body');
            $table->string('cover_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->date('published_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'status', 'published_at']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('type', 30);
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable();
            $table->string('location', 150)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('category', 60)->nullable();
            $table->string('image_path')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('consent_confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('achiever', 150);
            $table->string('group', 20);
            $table->string('level', 30);
            $table->unsignedSmallInteger('year')->index();
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('consent_confirmed')->default(false);
            $table->timestamps();
        });

        // Profil publik guru. Data pegawai lengkap ditambahkan pada Fase 3.
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('position', 100);
            $table->string('subject', 100)->nullable();
            $table->string('photo_path')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('consent_confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('contact', 100);
            $table->string('subject', 150);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'teachers', 'achievements', 'gallery_items', 'events', 'posts', 'school_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
