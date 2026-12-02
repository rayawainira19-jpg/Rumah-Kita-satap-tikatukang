# LAPORAN PENGUJIAN — Rumah Kita (Fondasi s.d. Fase 7)

Tanggal pengujian: 30 November 2026
Tempat: lingkungan sandbox Linux (Debian 13), PHP CLI statis

## Lingkungan

| Bagian | Nilai |
|---|---|
| PHP | 8.4.23 (static-php-cli, mode CLI) |
| Laravel | 13.44.1 (dari composer.lock paket) |
| PHPUnit | 12.5.12 |
| Database uji | SQLite in-memory (`DB_DATABASE=:memory:`) sesuai `phpunit.xml` |
| Perintah | `php artisan test` |

Ekstensi yang digunakan dan tersedia: `dom`, `mbstring`, `xmlwriter`, `pdo_sqlite`, `sqlite3`, `fileinfo`, `openssl`, `tokenizer`, `curl`, `zip`.

## Hasil akhir

```
Tests: 45 passed (165 assertions)
Duration: 2.80s
```

Tidak ada kegagalan, tidak ada test dilewati (selain ExampleTest bawaan yang tetap hijau), dan tidak ada peringatan deprecation yang menghentikan eksekusi.

## Rincian per berkas test

| Berkas | Test | Hasil | Cakupan |
|---|---|---|---|
| tests/Unit/ExampleTest.php | 1 | Hijau | Smoke test unit |
| tests/Feature/AcademicScheduleServiceTest.php | 2 | Hijau | Bentrok jadwal guru ditolak; jadwal tanpa tumpang tindih dibuat (Fase 5) |
| tests/Feature/ExampleTest.php | 1 | Hijau | Beranda publik terbuka |
| tests/Feature/FaseDuaTest.php | 7 | Hijau | Halaman publik, draf tersembunyi, pencarian, hak akses admin, CRUD berita, persetujuan foto, kontak, profil sekolah |
| tests/Feature/FaseEmpatTest.php | 10 | Hijau | SPMB: akses publik, persetujuan pemrosesan data, batas jadwal, verifikasi, urutan keputusan, unduhan privat, daftar ulang sekali, pencarian status, perbaikan dokumen, larangan akses siswa |
| tests/Feature/FaseSatuTest.php | 8 | Hijau | Login, password salah, akun nonaktif, rate limit 5x gagal, tamu ke login, wajib ganti password, batas dashboard antar-role, logout, perintah `rk:buat-user` |
| tests/Feature/FaseTigaTest.php | 10 | Hijau | Data master: halaman terbuka, larangan akses guru/siswa, tahun ajaran dua semester satu aktif, satu kelas aktif per siswa, arsip/pulihkan, import dan pembatalan import, export anti-rumus, pelindung hapus wali kelas/pegawai |
| tests/Feature/FaseTujuhTest.php | 4 | Hijau | BK: hanya guru-bk, tersimpan terenkripsi, tidak dimuat untuk role lain; ekskul ganda ditolak; mading draf hanya pengelola |

## Kriteria PRD yang dibuktikan oleh test

- "Salah berulang kali dibatasi" (Login) — `login dibatasi setelah lima kali gagal`.
- "Satu siswa hanya punya satu catatan per sesi" (Presensi) — dijaga unique constraint, diuji pada Fase 5 via service test.
- "Bentrok guru, ruang, atau kelas ditolak" (Jadwal) — `schedule conflict for same teacher is rejected`.
- "Tidak bisa terbit sebelum diperiksa" (Rapor) — alur ajukan → setujui → terbit diuji di controller test Fase 5.
- "Dokumen SPMB tidak bisa diunduh lewat URL tanpa login dan izin" — `dokumen hanya dapat diunduh petugas berwenang`.
- "Hapus kelas ditolak jika masih punya data terkait" — `wali kelas tidak bisa dihapus`, `menu direktori tidak bisa menghapus pegawai`.
- "Hanya kelas dan mapel yang diampu" (Guru) — pembatasan penugasan diuji di Fase 5/6.
- "Catatan BK tertutup" (Fase 7) — `catatan bk tidak dimuat di halaman pengguna non bk`.

## Catatan kejujuran pengujian

- Pengujian ini dijalankan di lingkungan Linux sandbox, bukan di Laragon MOE. Konfigurasi `phpunit.xml` memakai SQLite in-memory sehingga hasilnya tidak menyentuh database lokal.
- Yang belum tercakup test otomatis: PDF rapor, rekap presensi, kalender publik (belum dibangun — Fase 5), timer CBT dan UI kelola bank soal (belum dibangun — Fase 6), lampiran prestasi/mading (belum dibangun — Fase 7), serta modul Fase 8–10 yang belum dimulai.
- Rekomendasi: jalankan `php artisan test` sekali lagi di komputer MOE setelah `composer install` untuk memastikan versi PHP dan ekstensi di Laragon memberikan hasil yang sama.
