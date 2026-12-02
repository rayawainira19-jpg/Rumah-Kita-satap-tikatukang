<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'date'];
    }

    public function scopePublished(Builder $query, string $type): void
    {
        $query->where('type', $type)
            ->where('status', 'published')
            ->whereDate('published_at', '<=', today())
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
