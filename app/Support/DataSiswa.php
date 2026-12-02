<?php

namespace App\Support;

use Illuminate\Validation\Rule;

// Satu sumber aturan untuk formulir siswa dan import CSV.
class DataSiswa
{
    public const CSV = [
        'nis' => 'nis', 'nisn' => 'nisn', 'nama' => 'name', 'jenis_kelamin' => 'gender',
        'tempat_lahir' => 'birth_place', 'tanggal_lahir' => 'birth_date', 'alamat' => 'address',
        'nama_wali' => 'guardian_name', 'telepon_wali' => 'guardian_phone', 'tahun_masuk' => 'entry_year',
    ];

    public const STATUS = ['aktif' => 'Aktif', 'mutasi' => 'Mutasi keluar', 'lulus' => 'Lulus', 'nonaktif' => 'Nonaktif'];

    public static function fields(): array
    {
        return [
            'nis' => ['label' => 'NIS', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20']],
            'nisn' => ['label' => 'NISN', 'type' => 'text', 'rules' => ['nullable', 'digits:10']],
            'name' => ['label' => 'Nama lengkap', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'gender' => ['label' => 'Jenis kelamin', 'type' => 'select', 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'rules' => ['required', 'in:L,P']],
            'birth_place' => ['label' => 'Tempat lahir', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']],
            'birth_date' => ['label' => 'Tanggal lahir', 'type' => 'date', 'rules' => ['nullable', 'date', 'before_or_equal:today']],
            'address' => ['label' => 'Alamat', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
            'guardian_name' => ['label' => 'Nama orang tua/wali', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'guardian_phone' => ['label' => 'Nomor kontak wali', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20']],
            'entry_year' => ['label' => 'Tahun masuk', 'type' => 'number', 'rules' => ['nullable', 'integer', 'between:2000,2100']],
            'previous_school' => ['label' => 'Sekolah asal', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => self::STATUS, 'rules' => ['required', Rule::in(array_keys(self::STATUS))]],
            'status_note' => ['label' => 'Keterangan status (misalnya sekolah tujuan mutasi)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
            'photo' => ['label' => 'Foto', 'type' => 'image', 'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
        ];
    }

    public static function rules(?int $ignoreId = null): array
    {
        $rules = array_map(fn (array $field) => $field['rules'], self::fields());

        foreach (['nis', 'nisn'] as $name) {
            $rules[$name][] = Rule::unique('students', $name)->ignore($ignoreId);
        }

        return $rules;
    }

    public static function labels(): array
    {
        return array_map(fn (array $field) => $field['label'], self::fields());
    }
}
