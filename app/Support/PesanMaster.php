<?php

namespace App\Support;

class PesanMaster
{
    public static function semua(): array
    {
        return [
            'unique' => ':attribute sudah dipakai.',
            'regex' => 'Format :attribute tidak sesuai.',
            'digits' => ':attribute harus :digits angka.',
            'exists' => ':attribute tidak ditemukan.',
            'after' => ':attribute harus setelah tanggal mulai.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
        ] + PesanValidasi::SEMUA;
    }
}
