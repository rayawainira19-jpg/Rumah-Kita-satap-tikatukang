# Fase 10 — Laporan dan QA Akhir

## Cakupan sesuai PRD
- Statistik sekolah dihitung langsung dari database.
- Ekspor CSV untuk siswa, presensi, nilai yang telah dipublikasikan, peminjaman perpustakaan, dan SPMB.
- Perintah backup database manual dan terjadwal.
- Pembatasan dashboard laporan untuk super-admin, admin sekolah, kepala sekolah, dan operator.

## Instalasi
1. Backup proyek dan database terlebih dahulu.
2. Gabungkan folder `rumah-kita` pada overlay ini ke root proyek Laravel Fase 9.
3. Tidak ada migrasi database baru pada Fase 10.
4. Jalankan:
   - `php artisan optimize:clear`
   - `php artisan route:list --path=laporan`
   - `php artisan test`

## Penggunaan
- Dashboard: `/laporan`
- Ekspor CSV: pilih jenis laporan dan rentang tanggal pada dashboard.
- Ekspor nilai hanya mengambil nilai dengan `published_at` terisi.
- CSV menggunakan delimiter titik koma dan BOM UTF-8 agar lebih kompatibel dengan Excel.
- Nilai statistik diambil dari query database saat halaman dibuka.

## Backup database
Jalankan manual:

`php artisan rumahkita:backup --keep=14`

File backup disimpan di `storage/app/private/backups`, tidak melalui URL publik. Driver SQLite disalin menjadi file `.sqlite`; MySQL/MariaDB memerlukan program `mysqldump` tersedia di PATH atau tetapkan `MYSQLDUMP_PATH` pada environment. Driver lain belum didukung oleh perintah ini.

Penjadwalan harian pukul 01.00 sudah didaftarkan di `routes/console.php`. Agar berjalan otomatis pada server Linux, tambahkan cron Laravel scheduler:

`* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1`

Di Windows/Laragon, buat Task Scheduler yang menjalankan `php artisan schedule:run` setiap menit. Pastikan komputer/server hidup pada jadwalnya. Backup database tidak menggantikan backup berkas upload; direktori `storage/app/private` juga perlu dicadangkan ke media terpisah secara berkala.

## Batasan dan QA wajib
- Pengujian PHPUnit di lingkungan pembuat paket tidak dapat dijalankan karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia.
- Migrasi tidak diperlukan, tetapi query laporan dan backup wajib diuji pada database MOE.
- Cocokkan jumlah kartu statistik dengan `COUNT(*)` pada tabel sumber.
- Ekspor CSV dan bandingkan jumlah baris dengan hasil query database pada filter yang sama.
- Uji akses: role yang tidak diizinkan harus menerima HTTP 403.
- Uji backup dengan memeriksa file terbentuk, ukurannya masuk akal, dan lakukan simulasi restore pada database uji. Jangan menguji restore pada database produksi.
- Pastikan cron/scheduler berjalan dan backup disalin ke lokasi terpisah. Backup pada server yang sama bukan perlindungan penuh dari kerusakan server.

## Kriteria selesai
Laporan cocok dengan database, akses role benar, ekspor dapat dibuka, backup dapat dipulihkan pada database uji, dan pengujian seluruh fitur sebelumnya lulus.
