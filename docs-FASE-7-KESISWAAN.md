# Fase 7 — Modul Kesiswaan

## Cakupan sesuai PRD
- Bimbingan dan konseling (BK)
- Ekstrakurikuler
- OSIS
- Prestasi
- Mading sekolah

## Implementasi
- Catatan BK dibuat dan dibaca hanya oleh role `guru-bk`. Kolom catatan dan tindak lanjut menggunakan encrypted cast Laravel, sehingga nilai yang tersimpan di database berupa ciphertext.
- Data kegiatan ekstrakurikuler, pembina, jadwal, lokasi, anggota, serta tanggal bergabung/keluar.
- Pengurus OSIS menyimpan siswa, jabatan, periode, dan visi/misi.
- Prestasi menggunakan tabel `achievements` yang sudah tersedia dari fase sebelumnya. Pembuatan data mensyaratkan konfirmasi persetujuan publikasi; website publik hanya menampilkan data yang `is_published` dan `consent_confirmed`.
- Mading mendukung draf dan publikasi. Siswa hanya melihat konten yang sudah diterbitkan.
- Perubahan penting dicatat melalui `ActivityLog`.

## Hak akses utama
- `guru-bk`: membuat dan melihat catatan BK. Role lain tidak dapat membuka endpoint BK dan catatan tidak dimuat pada halaman umum.
- `super-admin`, `admin-sekolah`, `operator`: mengelola data ekstrakurikuler, OSIS, prestasi, serta moderasi/publikasi mading.
- `pembina-ekskul`: mendaftarkan dan mengakhiri keanggotaan ekstrakurikuler serta membuat konten mading.
- `guru`: membuat konten mading.
- `siswa`, `kepala-sekolah`, `wali-kelas`, dan peran yang diizinkan: melihat data kesiswaan umum; bukan catatan BK.

## Penerapan
1. Buat cadangan database terlebih dahulu.
2. Salin isi folder overlay ke akar proyek Laravel `rumah-kita`, timpa file sesuai struktur, tanpa menghapus file lain.
3. Jalankan:
   ```bash
   php artisan migrate
   php artisan db:seed --class=RoleSeeder
   php artisan route:list --path=kesiswaan
   php artisan test
   ```
4. Login dengan akun ber-role sesuai kewenangan dan buka `/kesiswaan`.

## Catatan pengujian
- Pemeriksaan sintaks PHP untuk file baru/berubah berhasil.
- `php artisan route:list --path=kesiswaan` menampilkan 9 route.
- Pengujian PHPUnit Fase 7 belum dapat dijalankan pada lingkungan pembuat paket karena ekstensi PHP `dom`, `mbstring`, `xmlwriter`, dan driver SQLite tidak tersedia. Jalankan pengujian di lingkungan Laragon MOE.
- Uji manual akses lintas-role wajib dilakukan, terutama memastikan akun selain `guru-bk` tidak dapat melihat catatan konseling.

## Batasan
- Modul ini belum menyediakan fitur unggah foto/dokumen prestasi dan lampiran mading.
- Belum ada formulir edit/hapus data untuk seluruh entitas; pengelolaan awal difokuskan pada pencatatan dan alur publikasi.
- Keanggotaan ekskul yang sudah ditutup tidak dapat dibuat ulang untuk siswa yang sama karena constraint unik riwayat; bila diperlukan, perlu alur reaktivasi khusus.
- Role `guru-bk` dan `pembina-ekskul` harus ditautkan ke akun yang tepat oleh administrator.
