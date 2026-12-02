<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentBulletin extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['is_published' => 'boolean', 'published_at' => 'datetime']; }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_user_id'); }
}
