<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionDocument extends Model
{
    protected $guarded = ['id'];

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }
}
