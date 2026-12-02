# Fase 9 — Portal Orang Tua/Wali

## Ruang lingkup PRD
- Data anak yang terhubung ke akun orang tua/wali.
- Informasi presensi, nilai, jadwal, dan pesan.
- Batas akses: orang tua/wali hanya dapat melihat anak yang secara eksplisit ditautkan dan diverifikasi sekolah.

## Implementasi
- Relasi `parent_student` menyimpan akun wali, siswa, hubungan keluarga, petugas penaut, dan waktu verifikasi.
- Portal menampilkan presensi terbaru, jadwal kelas aktif, nilai yang telah dipublikasikan, dan rapor yang telah dipublikasikan.
- Percakapan pesan terikat pada siswa dan akun wali.
- Penautan/perubahan relasi hanya dapat dilakukan Super Admin, Admin Sekolah, atau Operator.
- Orang tua hanya dapat membuka percakapan miliknya dan anak yang terhubung.
- Petugas sekolah yang diizinkan dapat membaca dan membalas percakapan.

## Penerapan
Paket ini mencakup overlay Fase 8 dan Fase 9 untuk source ZIP yang diberikan. Ekstrak folder `rumah-kita` ke root proyek. Jangan mengganti `.env`, database lokal, `vendor`, atau `node_modules`.

Jalankan:

```bash
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan optimize:clear
php artisan route:list --path=portal-orang-tua
php artisan test
```

## Alur penggunaan
1. Operator membuat akun dengan role `orang-tua` melalui pengelolaan akun yang sudah ada.
2. Operator menautkan akun wali ke data siswa melalui endpoint/form penautan portal.
3. Orang tua login dan membuka `/portal-orang-tua`.
4. Orang tua melihat data yang telah diterbitkan dan mengirim pesan tentang anak yang terhubung.
5. Petugas sekolah membuka percakapan dan memberikan balasan.

## Catatan dan batasan
- Pencocokan orang tua dengan siswa tidak dilakukan otomatis hanya berdasarkan nama atau nomor telepon; penautan harus diverifikasi operator untuk mencegah akses ke anak yang salah.
- Pengujian PHP syntax dan route registration berhasil pada lingkungan pembuat. `php artisan view:cache` dan PHPUnit tidak dapat dijalankan karena ekstensi PHP `dom`, `mbstring`, dan `xmlwriter` tidak tersedia di lingkungan pembuat.
- Jalankan migrasi dan seluruh test di komputer MOE. Lakukan uji akses silang menggunakan dua akun wali berbeda sebelum produksi.
- Fitur notifikasi email/WhatsApp dan unggah dokumen wali belum termasuk ruang lingkup Fase 9 pada PRD.
