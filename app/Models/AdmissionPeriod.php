<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'opens_at' => 'date', 'closes_at' => 'date', 'announce_at' => 'date',
            'paths' => 'array', 'quotas' => 'array', 'is_open' => 'boolean', 'results_published' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(Applicant::class);
    }

    // Periode yang diumumkan kepada publik. Hanya satu yang boleh aktif.
    public static function current(): ?self
    {
        return self::where('is_open', true)->latest('id')->first();
    }

    public function acceptsRegistration(): bool
    {
        $today = now(config('spmb.zona_waktu'))->toDateString();

        return $this->is_open
            && $this->opens_at->toDateString() <= $today
            && $today <= $this->closes_at->toDateString();
    }

    public function pathOptions(): array
    {
        return array_intersect_key(config('spmb.jalur'), array_flip($this->paths));
    }

    public function requirementList(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->requirements))));
    }
}
