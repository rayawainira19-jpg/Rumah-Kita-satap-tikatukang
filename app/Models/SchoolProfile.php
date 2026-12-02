<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    // Hanya diisi dari data yang sudah divalidasi di ProfileController.
    protected $guarded = ['id'];

    public static function current(): self
    {
        return static::first() ?? new static;
    }
}
