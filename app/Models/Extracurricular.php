<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Extracurricular extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function supervisor(): BelongsTo { return $this->belongsTo(Teacher::class, 'supervisor_teacher_id'); }
    public function memberships(): HasMany { return $this->hasMany(ExtracurricularMember::class); }
}
