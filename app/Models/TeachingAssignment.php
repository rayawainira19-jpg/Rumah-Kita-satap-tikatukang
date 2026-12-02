<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingAssignment extends Model
{
    protected $guarded = ['id'];

    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function classroom(): BelongsTo { return $this->belongsTo(Classroom::class); }
    public function semester(): BelongsTo { return $this->belongsTo(Semester::class); }
    public function schedules(): HasMany { return $this->hasMany(Schedule::class); }
    public function grades(): HasMany { return $this->hasMany(Grade::class); }
}
