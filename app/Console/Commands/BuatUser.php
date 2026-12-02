<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BuatUser extends Command
{
    protected $signature = 'rk:buat-user {username} {role* : slug role, boleh lebih dari satu} {--nama= : Nama lengkap}';

    protected $description = 'Membuat akun dengan password awal acak';

    public function handle(): int
    {
        $username = $this->argument('username');
        $slugs = array_unique($this->argument('role'));
        $roles = Role::whereIn('slug', $slugs)->get();

        if ($roles->count() !== count($slugs)) {
            $this->error('Role tidak dikenal. Pilihan: '.implode(', ', array_keys(config('rumahkita.roles'))));
            $this->line('Pastikan RoleSeeder sudah dijalankan.');

            return self::FAILURE;
        }

        if (! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $this->error('Username 3-50 karakter: huruf, angka, titik, garis bawah, atau tanda minus.');

            return self::FAILURE;
        }

        if (User::where('username', $username)->exists()) {
            $this->error('Username sudah dipakai.');

            return self::FAILURE;
        }

        $password = Str::password(12, symbols: false);

        $user = User::create([
            'name' => $this->option('nama') ?: $username,
            'username' => $username,
            'password' => $password,
        ]);
        $user->roles()->attach($roles->pluck('id'));

        $this->info("Akun $username dibuat.");
        $this->line("Password awal (hanya tampil sekali): $password");

        return self::SUCCESS;
    }
}
