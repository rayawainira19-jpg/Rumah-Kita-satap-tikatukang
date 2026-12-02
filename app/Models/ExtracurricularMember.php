<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtracurricularMember extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['joined_at' => 'date', 'left_at' => 'date']; }
    public function extracurricular(): BelongsTo { return $this->belongsTo(Extracurricular::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
