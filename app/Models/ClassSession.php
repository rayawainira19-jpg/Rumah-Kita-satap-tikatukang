<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['date' => 'date']; }
    public function schedule(): BelongsTo { return $this->belongsTo(Schedule::class); }
    public function attendances(): HasMany { return $this->hasMany(Attendance::class); }
}
