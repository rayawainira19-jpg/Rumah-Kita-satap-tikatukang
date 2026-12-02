<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereDate('starts_on', '>=', today())->orWhereDate('ends_on', '>=', today());
        })->orderBy('starts_on');
    }
}
