<?php

namespace App\Support;

class PesanSpmb
{
    public static function semua(): array
    {
        return [
            'accepted' => 'Persetujuan orang tua/wali wajib dicentang.',
            'array' => ':attribute tidak sesuai.',
            'paths.required' => 'Pilih minimal satu jalur.',
        ] + PesanMaster::semua();
    }
}
