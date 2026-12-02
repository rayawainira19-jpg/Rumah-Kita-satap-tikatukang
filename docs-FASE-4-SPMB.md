# Fase 4 — SPMB Online Rumah Kita

## Ruang lingkup implementasi

Fase ini membangun alur Penerimaan Murid Baru dari halaman publik sampai daftar ulang.

- Halaman informasi dan formulir SPMB publik.
- Empat jalur pendaftaran: domisili, afirmasi, prestasi, dan mutasi.
- Pengaturan periode, tanggal pendaftaran, tanggal pengumuman, daya tampung keseluruhan, kuota per jalur, dan daftar dokumen melalui dashboard.
- Persetujuan pemrosesan data calon murid oleh orang tua/wali dicatat melalui `consent_at`.
- Nomor pendaftaran acak dan unik.
- Unggah dokumen PDF/JPG/JPEG/PNG, maksimal 5 MB per file dan maksimal 8 dokumen.
- Dokumen disimpan pada disk `local` Laravel (`storage/app/private`), bukan direktori publik.
- Pengecekan status memakai nomor pendaftaran dan tanggal lahir.
- Pengiriman ulang dokumen jika operator meminta perbaikan.
- Pemeriksaan dokumen oleh petugas; seluruh persyaratan harus dicentang sebelum status terverifikasi.
- Keputusan diterima/tidak diterima hanya dapat dicatat setelah verifikasi.
- Pengumuman hasil dikendalikan oleh petugas dan tanggal pengumuman.
- Daftar ulang hanya dapat dilakukan setelah hasil diumumkan; proses membuat data `students` dan menghubungkannya ke pendaftar.
- Audit log untuk pembuatan/perubahan periode, pendaftaran, verifikasi, keputusan, penghapusan, dan daftar ulang.

## Role dan akses

- Publik: melihat informasi, mendaftar, cek status, dan mengirim dokumen perbaikan.
- Super Admin, Admin Sekolah, Operator: mengelola periode dan pendaftar melalui `/data/spmb`.
- Unduhan dokumen hanya tersedia melalui route internal yang dilindungi autentikasi dan role `super-admin`, `admin-sekolah`, atau `operator`.
- File dokumen tidak mempunyai URL publik dan tidak disimpan di `public/storage`.

## Alur bisnis

1. Operator membuat tahun ajaran di Data Master.
2. Operator membuat periode SPMB, mengatur empat jalur, tanggal buka/tutup, tanggal pengumuman, kuota, dan dokumen wajib.
3. Publik mengisi data calon murid dan orang tua/wali, menyetujui pemrosesan data, lalu mengunggah dokumen.
4. Sistem membuat nomor pendaftaran dan menyimpan berkas secara privat.
5. Operator memeriksa data dan dokumen. Jika belum sesuai, operator meminta perbaikan dengan catatan.
6. Orang tua/wali mengirim ulang dokumen menggunakan nomor pendaftaran dan tanggal lahir.
7. Setelah seluruh dokumen diverifikasi, petugas mencatat keputusan seleksi. Kuota keseluruhan dan kuota jalur diperiksa dalam transaksi database.
8. Hasil hanya ditampilkan setelah diumumkan.
9. Setelah hasil diumumkan, operator memproses daftar ulang. Satu pendaftar hanya dapat dibuat menjadi satu data siswa.

## Aturan penting

- Hanya satu periode yang dapat ditampilkan sebagai periode aktif.
- Pendaftaran ditolak di luar rentang tanggal yang ditentukan.
- NISN opsional; jika diisi harus 10 digit.
- File dibatasi pada PDF/JPG/JPEG/PNG dan 5 MB per berkas.
- Dokumen yang masih dirujuk tidak boleh diakses tanpa login dan izin role.
- Kuota bernilai kosong berarti tidak ada batas khusus untuk jalur tersebut; kuota `0` berarti tidak ada kursi untuk jalur itu.
- Sistem tidak melakukan seleksi otomatis. Keputusan tetap menjadi kewenangan petugas sekolah dan harus mengikuti juknis pemerintah daerah.
- Daftar ulang ditolak sebelum hasil diumumkan dan ditolak jika NISN sudah digunakan oleh data siswa.

## Penerapan

Dari root proyek, jalankan:

```bash
php artisan migrate
php artisan route:list --path=spmb
php artisan route:list --path=data/spmb
php artisan test --filter=FaseEmpatTest
```

Pastikan `storage/app/private` dapat ditulis oleh proses PHP. Tidak perlu menjalankan `storage:link` untuk dokumen SPMB.

## Berkas perubahan fase 4

- `routes/web.php`, `routes/spmb.php`
- `app/Http/Controllers/Spmb/ApplicantController.php`
- `app/Http/Controllers/Spmb/PeriodController.php`
- `app/Http/Controllers/Spmb/PublicController.php`
- `app/Http/Controllers/Reports/FinalReportController.php`
- `app/Models/AdmissionPeriod.php`, `app/Models/Applicant.php`, `app/Models/ApplicantDocument.php`
- `config/spmb.php`
- `database/migrations/2026_12_01_000001_create_applicant_documents_table.php`
- `database/migrations/2026_12_01_000002_add_quotas_to_admission_periods.php`
- View SPMB publik dan petugas
- `tests/Feature/FaseEmpatTest.php`

## Hasil pemeriksaan pada sesi perbaikan

- Sintaks PHP pada file yang diubah: lulus.
- Route SPMB terdaftar: 19 route, termasuk upload ulang dan unduhan dokumen privat.
- Kompilasi Blade untuk view SPMB yang diubah: lulus.
- PHPUnit belum dapat dijalankan pada lingkungan ini karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia. Jalankan ulang tes di lingkungan PHP/Laragon MOE sebelum deployment.
