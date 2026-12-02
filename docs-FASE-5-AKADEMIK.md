# Fase 5 — Modul Akademik Rumah Kita

## Dasar PRD

Mengikuti roadmap PRD SIM Sekolah Rumah Kita Satap Tikatukang halaman 11, Fase 5 mencakup jadwal, presensi, jurnal, nilai, rapor, dan kalender. Kriteria selesai utama: bentrok jadwal dan presensi duplikat ditolak.

## Fitur yang ditambahkan

- Penugasan mengajar yang menghubungkan guru, mata pelajaran, rombongan belajar, dan semester.
- Jadwal pelajaran dengan validasi rentang waktu serta pemeriksaan bentrok guru, kelas, dan ruang.
- Pembuatan sesi pembelajaran berdasarkan jadwal dan tanggal; satu jadwal hanya memiliki satu sesi pada tanggal yang sama.
- Jurnal pembelajaran berisi topik dan catatan.
- Presensi per sesi dengan status hadir, izin, sakit, atau alpa. Kombinasi sesi dan siswa unik; pengiriman ulang data yang sama ditolak, bukan menggandakan catatan.
- Input nilai per penugasan, siswa, dan komponen. Nilai dibatasi 0–100 dan kombinasi tersebut unik.
- Alur rapor: diajukan → disetujui Kepala Sekolah → diterbitkan. Rapor tidak dapat diterbitkan sebelum disetujui.
- Kalender akademik dengan rentang tanggal, kategori, deskripsi, dan pilihan publikasi.
- Tautan akun pengguna ke data guru agar pembatasan penugasan guru dapat diterapkan.
- Audit log untuk perubahan penugasan, jadwal, jurnal, presensi, nilai, rapor, dan kalender.

## Role dan batas akses

- Super Admin, Admin Sekolah, Operator: mengelola penugasan, jadwal, kalender; dapat membantu proses akademik.
- Guru: hanya dapat mengelola jurnal, presensi, dan nilai pada penugasan miliknya setelah akun ditautkan ke data guru.
- Wali Kelas: dapat mengajukan rapor hanya untuk siswa di kelas binaannya setelah akun ditautkan ke data guru.
- Kepala Sekolah: menyetujui dan menerbitkan rapor.
- Semua pembatasan dilakukan di controller/backend, bukan hanya dengan menyembunyikan menu.

## Database

Migrasi baru `2026_11_30_000003_create_academic_module_tables.php` menambahkan `teaching_assignments`, `schedules`, `class_sessions`, `attendances`, `grades`, `report_cards`, dan `academic_events`, serta kolom `teachers.user_id` untuk pengaitan akun.

## Penerapan

Salin isi ZIP overlay ke root proyek yang sudah ada. Jangan mengganti `.env`, database lokal, `vendor`, atau `node_modules`. Jalankan:

```bash
php artisan migrate
php artisan route:list --path=akademik
php artisan test --filter=AcademicScheduleServiceTest
```

Buka `/akademik` dari dashboard. Operator perlu menyiapkan data tahun ajaran, semester, guru, mapel, rombel, serta anggota kelas dari Fase 3 terlebih dahulu. Operator juga perlu menautkan akun guru ke data guru sebelum guru menggunakan modul.

## Batas verifikasi sesi pengembangan

- Pemeriksaan sintaks PHP dan registrasi route dilakukan.
- Pengujian migrasi/database dan PHPUnit belum dapat dilakukan di lingkungan pembuat karena tidak tersedia driver PDO SQLite dan ekstensi DOM. Jalankan perintah penerapan dan pengujian di lingkungan PHP lokal yang memiliki driver database serta ekstensi yang dibutuhkan.
- PDF rapor, rekap statistik presensi, dan tampilan kalender publik belum ditambahkan pada overlay ini; alur status dan penerbitan rapor sudah tersedia.
