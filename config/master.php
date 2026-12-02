<?php

// Data master sederhana yang dilayani MasterController. 'unique' diperiksa di controller.

return [
    'tahun-ajaran' => [
        'label' => 'Tahun Ajaran', 'model' => App\Models\AcademicYear::class, 'title' => 'name',
        'fields' => [
            'name' => ['label' => 'Tahun ajaran (contoh 2026/2027)', 'type' => 'text', 'unique' => true, 'rules' => ['required', 'regex:/^\d{4}\/\d{4}$/']],
            'starts_on' => ['label' => 'Tanggal mulai', 'type' => 'date', 'rules' => ['required', 'date']],
            'ends_on' => ['label' => 'Tanggal selesai', 'type' => 'date', 'rules' => ['required', 'date', 'after:starts_on']],
        ],
    ],
    'mapel' => [
        'label' => 'Mata Pelajaran', 'model' => App\Models\Subject::class, 'title' => 'name',
        'fields' => [
            'code' => ['label' => 'Kode', 'type' => 'text', 'unique' => true, 'rules' => ['required', 'string', 'max:20']],
            'name' => ['label' => 'Nama mata pelajaran', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
            'weekly_hours' => ['label' => 'Jam pelajaran per minggu', 'type' => 'number', 'rules' => ['required', 'integer', 'between:0,40']],
        ],
    ],
    'pegawai' => [
        'label' => 'Guru dan Staf', 'model' => App\Models\Teacher::class, 'title' => 'name',
        'fields' => [
            'name' => ['label' => 'Nama lengkap', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'kind' => ['label' => 'Jenis', 'type' => 'select', 'options' => ['guru' => 'Guru', 'staf' => 'Staf'], 'rules' => ['required', 'in:guru,staf']],
            'position' => ['label' => 'Jabatan', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
            'subject' => ['label' => 'Mata pelajaran', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']],
            'nip' => ['label' => 'NIP (jika ada)', 'type' => 'text', 'unique' => true, 'rules' => ['nullable', 'string', 'max:30']],
            'nuptk' => ['label' => 'NUPTK (jika ada)', 'type' => 'text', 'unique' => true, 'rules' => ['nullable', 'string', 'max:30']],
            'phone' => ['label' => 'Nomor kontak', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20']],
            'address' => ['label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
            'employment_status' => ['label' => 'Status kepegawaian', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:50']],
        ],
    ],
];
