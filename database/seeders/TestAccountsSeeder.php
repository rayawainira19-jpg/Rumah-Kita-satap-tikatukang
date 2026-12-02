<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class TestAccountsSeeder extends Seeder
{
    /**
     * Create predictable role accounts for local acceptance testing only.
     * Run explicitly with: php artisan db:seed --class=TestAccountsSeeder
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Akun pengujian hanya boleh dibuat pada APP_ENV=local atau testing.');
        }

        $accounts = [
            ['name' => 'Penguji Super Admin', 'username' => 'test.superadmin', 'email' => 'test.superadmin@rumahkita.local', 'role' => 'super-admin'],
            ['name' => 'Penguji Admin Sekolah', 'username' => 'test.admin', 'email' => 'test.admin@rumahkita.local', 'role' => 'admin-sekolah'],
            ['name' => 'Penguji Kepala Sekolah', 'username' => 'test.kepsek', 'email' => 'test.kepsek@rumahkita.local', 'role' => 'kepala-sekolah'],
            ['name' => 'Penguji Operator', 'username' => 'test.operator', 'email' => 'test.operator@rumahkita.local', 'role' => 'operator'],
            ['name' => 'Penguji Guru', 'username' => 'test.guru', 'email' => 'test.guru@rumahkita.local', 'role' => 'guru'],
            ['name' => 'Penguji Wali Kelas', 'username' => 'test.walikelas', 'email' => 'test.walikelas@rumahkita.local', 'role' => 'wali-kelas'],
            ['name' => 'Penguji Guru BK', 'username' => 'test.gurubk', 'email' => 'test.gurubk@rumahkita.local', 'role' => 'guru-bk'],
            ['name' => 'Penguji Pustakawan', 'username' => 'test.pustakawan', 'email' => 'test.pustakawan@rumahkita.local', 'role' => 'pustakawan'],
            ['name' => 'Penguji Pembina Ekskul', 'username' => 'test.pembina', 'email' => 'test.pembina@rumahkita.local', 'role' => 'pembina-ekskul'],
            ['name' => 'Penguji Siswa', 'username' => 'test.siswa', 'email' => 'test.siswa@rumahkita.local', 'role' => 'siswa'],
            ['name' => 'Penguji Orang Tua', 'username' => 'test.orangtua', 'email' => 'test.orangtua@rumahkita.local', 'role' => 'orang-tua'],
        ];

        $password = 'RumahKita#2026';

        foreach ($accounts as $account) {
            $role = Role::where('slug', $account['role'])->first();
            if (! $role) {
                throw new RuntimeException("Role {$account['role']} belum tersedia. Jalankan RoleSeeder terlebih dahulu.");
            }

            $user = User::updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'is_active' => true,
                ]
            );

            $user->roles()->sync([$role->id]);
        }

        $this->command?->info('11 akun pengujian berhasil dibuat/diperbarui. Password semua akun: '.$password);
        $this->command?->warn('Gunakan hanya pada database lokal/pengujian. Jangan gunakan password ini di server produksi.');
    }
}
