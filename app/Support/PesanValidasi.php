<?php

namespace App\Support;

class PesanValidasi
{
    public const SEMUA = [
        'required' => ':attribute wajib diisi.',
        'required_if' => ':attribute wajib diisi untuk status ini.',
        'required_without' => 'Isi foto atau tautan video.',
        'accepted_if' => 'Centang persetujuan sebelum menampilkan di website.',
        'max' => ':attribute terlalu panjang atau terlalu besar.',
        'image' => ':attribute harus berupa gambar.',
        'mimes' => ':attribute harus berformat JPG, PNG, atau WEBP.',
        'uploaded' => ':attribute gagal diunggah. Perkecil ukuran file.',
        'url' => ':attribute harus berupa tautan http atau https.',
        'email' => ':attribute bukan email yang benar.',
        'date' => ':attribute bukan tanggal yang benar.',
        'after_or_equal' => ':attribute tidak boleh sebelum tanggal mulai.',
        'integer' => ':attribute harus berupa angka bulat.',
        'numeric' => ':attribute harus berupa angka.',
        'between' => ':attribute di luar batas yang diizinkan.',
        'in' => 'Pilihan :attribute tidak dikenal.',
    ];
}
