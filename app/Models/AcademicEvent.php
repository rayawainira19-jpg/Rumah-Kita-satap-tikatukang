<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicEvent extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['starts_on' => 'date', 'ends_on' => 'date', 'is_published' => 'boolean']; }
}
