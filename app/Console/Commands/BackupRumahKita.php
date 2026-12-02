<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class BackupRumahKita extends Command
{
    protected $signature = 'rumahkita:backup {--keep=14 : Jumlah backup terbaru yang dipertahankan}';
    protected $description = 'Mencadangkan database Rumah Kita ke storage privat.';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $directory = 'backups';
        $disk->makeDirectory($directory);
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $filename = 'rumah-kita-'.$driver.'-'.now()->format('Ymd-His');

        try {
            if ($driver === 'sqlite') {
                $source = config("database.connections.{$connection}.database");
                if (!$source || $source === ':memory:' || !is_file($source)) {
                    $this->error('Database SQLite tidak ditemukan atau menggunakan :memory:.');
                    return self::FAILURE;
                }
                DB::connection()->getPdo(); // pastikan koneksi aktif sebelum menyalin.
                $target = storage_path('app/private/'.$directory.'/'.$filename.'.sqlite');
                if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
                if (!copy($source, $target)) throw new \RuntimeException('Gagal menyalin file SQLite.');
                @chmod($target, 0600);
                $stored = true;
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                $path = storage_path('app/private/'.$directory.'/'.$filename.'.sql');
                if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
                $config = config("database.connections.{$connection}");
                $binary = env('MYSQLDUMP_PATH', 'mysqldump');
                $process = new Process([$binary, '--single-transaction', '--quick', '--skip-lock-tables', '-h', (string)$config['host'], '-P', (string)($config['port'] ?? 3306), '-u', (string)$config['username'], (string)$config['database']]);
                $process->setEnv(['MYSQL_PWD' => (string)($config['password'] ?? '')]);
                $process->setTimeout(600);
                $process->run();
                if (!$process->isSuccessful()) throw new \RuntimeException('mysqldump gagal: '.$process->getErrorOutput());
                file_put_contents($path, $process->getOutput(), LOCK_EX);
                @chmod($path, 0600);
                $stored = true;
            } else {
                $this->error("Driver database '{$driver}' belum didukung oleh perintah backup ini.");
                return self::FAILURE;
            }

            $files = collect($disk->files($directory))->filter(fn($file)=>str_starts_with(basename($file), 'rumah-kita-'))->sortDesc()->values();
            $keep = max(1, (int)$this->option('keep'));
            foreach ($files->slice($keep) as $old) $disk->delete($old);
            $this->info('Backup database berhasil dibuat di storage/app/private/backups.');
            $this->line('Jumlah backup yang dipertahankan: '.$keep);
            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Backup gagal. Periksa konfigurasi database dan log aplikasi.');
            return self::FAILURE;
        }
    }
}
