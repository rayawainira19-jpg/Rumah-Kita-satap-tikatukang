# Fase 8 — Administrasi

## Basis pemeriksaan
Paket dibuat berdasarkan source ZIP MOE `rumah-kita(1).zip`, yang berisi Laravel app dengan migrasi Fase 1–7, route `master`, `academic`, `elearning`, dan `student-affairs`, serta role `pustakawan` yang telah didefinisikan.

## Modul
- Perpustakaan: katalog buku, pencarian judul/penulis/ISBN/kategori, stok tersedia.
- Peminjaman: transaksi buku oleh pustakawan/operator, tanggal jatuh tempo, pengembalian, riwayat.
- Inventaris: kode aset unik, kategori, lokasi, jumlah, kondisi.
- Dokumen administrasi: metadata dan berkas privat, kategori, nomor dokumen, tingkat akses.

## Keamanan/integritas
- Semua route memerlukan autentikasi dan status akun siap.
- Pencatatan/pengembalian buku hanya untuk pustakawan atau pengelola berwenang.
- Pengurangan stok dan pencatatan pinjaman dilakukan dalam transaksi DB dengan row lock.
- Pengembalian memeriksa status agar stok tidak ditambah dua kali.
- Berkas dokumen disimpan pada disk `local`, bukan direktori publik; unduhan melalui route berotorisasi.
- Inventaris dan dokumen hanya dikelola admin/operator. Kepala sekolah hanya dapat mengunduh dokumen dengan access level `pimpinan`.

## Penerapan
1. Backup database dan proyek.
2. Gabungkan isi folder `rumah-kita` ke root proyek; jangan mengganti `.env`, database, `vendor`, atau `node_modules`.
3. Jalankan `php artisan migrate`.
4. Jalankan `php artisan optimize:clear`.
5. Jalankan `php artisan route:list --path=administrasi`.
6. Jalankan `php artisan test`.
7. Buka `/administrasi`.

## Catatan batasan
- Satu transaksi pinjam per buku dicatat; kebijakan batas jumlah buku per siswa, denda keterlambatan, perpanjangan, dan notifikasi belum termasuk.
- Belum ada fitur edit/hapus katalog buku melalui UI dan belum ada ekspor laporan.
- Role `siswa` dapat melihat katalog, tetapi pengaitan akun login siswa dengan record `students` tidak tersedia pada skema proyek yang diperiksa; oleh karena itu transaksi pinjam dicatat oleh pustakawan/operator dengan memilih data siswa.
- Uji migrasi, database engine, alur concurrency, dan otorisasi harus dijalankan pada environment MOE sebelum produksi.
