<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['score' => 'decimal:2', 'published_at' => 'datetime']; }
    public function assignment(): BelongsTo { return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
