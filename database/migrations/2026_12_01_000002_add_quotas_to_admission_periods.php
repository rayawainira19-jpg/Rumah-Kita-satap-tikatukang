<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom quotas sudah tersedia pada tabel admission_periods.
        // Tidak perlu menambahkannya kembali.
    }

    public function down(): void
    {
        // Tidak menghapus quotas karena kolom tersebut
        // sudah dikelola oleh migrasi sebelumnya.
    }
};
