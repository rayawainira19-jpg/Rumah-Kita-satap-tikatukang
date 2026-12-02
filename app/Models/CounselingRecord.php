<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounselingRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['counseled_at' => 'date', 'notes' => 'encrypted', 'follow_up' => 'encrypted'];
    }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function counselor(): BelongsTo { return $this->belongsTo(User::class, 'counselor_user_id'); }
}
