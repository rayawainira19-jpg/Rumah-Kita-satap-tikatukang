# Fase 6 — E-Learning

## Cakupan
- Materi pembelajaran per `teaching_assignment` dengan berkas privat.
- Tugas dan pengumpulan jawaban/berkas oleh siswa.
- Bank soal pilihan ganda per penugasan mengajar.
- CBT dengan jadwal, durasi, satu percobaan per siswa, dan penilaian otomatis.

## Instalasi
1. Ekstrak overlay ini ke root proyek Laravel (folder `rumah-kita/`).
2. Pastikan overlay Fase 4 dan 5 sudah diterapkan.
3. Jalankan `php artisan migrate`.
4. Jalankan `php artisan route:list --path=elearning`.

## Akses
- `/elearning` — guru/pengelola dan siswa.
- Guru/pengelola membuat materi dan tugas menggunakan ID penugasan mengajar yang sudah tersedia di Fase 5.
- Siswa hanya melihat materi, tugas, dan ujian dari kelas aktifnya. Relasi kelas ditentukan melalui `student_class_histories` yang `left_at`-nya NULL.

## Keamanan dan batasan implementasi
- Berkas materi dan jawaban disimpan di disk `local` (privat), bukan URL publik.
- Siswa hanya dapat mengumpulkan tugas dan mengikuti ujian untuk penugasan kelas aktifnya.
- Jawaban benar tidak dikirim ke tampilan ujian; penilaian dilakukan di server.
- Satu pengumpulan tugas dan satu percobaan CBT per siswa dijaga oleh unique constraint database.
- Guru hanya dapat membuat konten untuk penugasan yang terhubung ke akun gurunya; admin/operator dapat membantu pengelolaan.
- Fase ini belum menyediakan timer real-time di browser, pengacakan soal, pencegahan kecurangan, unduh berkas privat, dan UI lengkap untuk mengelola bank soal/ujian. Fitur tersebut perlu pengembangan lanjutan sebelum pemakaian produksi.

## Pengujian
Jalankan `php artisan test`. Pengujian integrasi database dan otorisasi wajib dilakukan pada lingkungan MOE sebelum dipakai produksi.
