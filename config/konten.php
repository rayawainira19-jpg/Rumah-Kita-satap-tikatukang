<?php

// Definisi jenis konten yang dikelola admin. Satu controller dan satu form melayani semuanya.

$image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

$publish = [
    'is_published' => ['label' => 'Tampilkan di website', 'type' => 'checkbox', 'rules' => ['required', 'boolean']],
    'consent_confirmed' => [
        'label' => 'Persetujuan publikasi sudah diperoleh (orang tua/wali untuk siswa)',
        'type' => 'checkbox',
        'rules' => ['required', 'boolean', 'accepted_if:is_published,1'],
    ],
];

$post = [
    'title' => ['label' => 'Judul', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
    'category' => ['label' => 'Kategori', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
    'body' => ['label' => 'Isi', 'type' => 'textarea', 'rules' => ['required', 'string']],
    'cover_path' => ['label' => 'Gambar sampul', 'type' => 'image', 'rules' => $image],
    'status' => [
        'label' => 'Status', 'type' => 'select', 'rules' => ['required', 'in:draft,published'],
        'options' => ['draft' => 'Draf', 'published' => 'Publikasi'],
    ],
    'published_at' => ['label' => 'Tanggal publikasi', 'type' => 'date', 'rules' => ['nullable', 'date', 'required_if:status,published']],
];

$eventTypes = ['akademik' => 'Akademik', 'nonakademik' => 'Nonakademik', 'hari-besar' => 'Hari Besar', 'ujian' => 'Ujian'];
$levels = ['sekolah' => 'Sekolah', 'kecamatan' => 'Kecamatan', 'kabupaten' => 'Kabupaten/Kota', 'provinsi' => 'Provinsi', 'nasional' => 'Nasional', 'internasional' => 'Internasional'];

return [
    'berita' => [
        'label' => 'Berita', 'model' => App\Models\Post::class, 'scope' => ['type' => 'berita'],
        'title' => 'title', 'fields' => $post,
    ],
    'pengumuman' => [
        'label' => 'Pengumuman', 'model' => App\Models\Post::class, 'scope' => ['type' => 'pengumuman'],
        'title' => 'title', 'fields' => $post,
    ],
    'agenda' => [
        'label' => 'Agenda', 'model' => App\Models\Event::class, 'scope' => [], 'title' => 'title',
        'fields' => [
            'title' => ['label' => 'Nama kegiatan', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
            'type' => ['label' => 'Jenis', 'type' => 'select', 'rules' => ['required', 'in:'.implode(',', array_keys($eventTypes))], 'options' => $eventTypes],
            'starts_on' => ['label' => 'Tanggal mulai', 'type' => 'date', 'rules' => ['required', 'date']],
            'ends_on' => ['label' => 'Tanggal selesai', 'type' => 'date', 'rules' => ['nullable', 'date', 'after_or_equal:starts_on']],
            'location' => ['label' => 'Lokasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'description' => ['label' => 'Keterangan', 'type' => 'textarea', 'rules' => ['nullable', 'string']],
        ],
    ],
    'galeri' => [
        'label' => 'Galeri', 'model' => App\Models\GalleryItem::class, 'scope' => [], 'title' => 'title',
        'fields' => [
            'title' => ['label' => 'Judul', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
            'category' => ['label' => 'Kategori kegiatan', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
            'image_path' => ['label' => 'Foto', 'type' => 'image', 'rules' => array_merge($image, ['required_without:video_url'])],
            'video_url' => ['label' => 'Tautan video', 'type' => 'url', 'rules' => ['nullable', 'url:http,https', 'max:255']],
        ] + $publish,
    ],
    'prestasi' => [
        'label' => 'Prestasi', 'model' => App\Models\Achievement::class, 'scope' => [], 'title' => 'title',
        'fields' => [
            'title' => ['label' => 'Nama prestasi', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
            'achiever' => ['label' => 'Peraih', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'group' => ['label' => 'Kelompok', 'type' => 'select', 'rules' => ['required', 'in:siswa,guru'], 'options' => ['siswa' => 'Siswa', 'guru' => 'Guru']],
            'level' => ['label' => 'Tingkat', 'type' => 'select', 'rules' => ['required', 'in:'.implode(',', array_keys($levels))], 'options' => $levels],
            'year' => ['label' => 'Tahun', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1990,2100']],
            'description' => ['label' => 'Keterangan', 'type' => 'textarea', 'rules' => ['nullable', 'string']],
        ] + $publish,
    ],
    'guru' => [
        'label' => 'Direktori Guru', 'model' => App\Models\Teacher::class, 'scope' => [], 'title' => 'name', 'locked' => true,
        'fields' => [
            'name' => ['label' => 'Nama', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'position' => ['label' => 'Jabatan', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
            'subject' => ['label' => 'Mata pelajaran', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']],
            'photo_path' => ['label' => 'Foto', 'type' => 'image', 'rules' => $image],
            'bio' => ['label' => 'Profil singkat', 'type' => 'textarea', 'rules' => ['nullable', 'string']],
        ] + $publish,
    ],
];
