<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Applicant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'consent_at' => 'datetime', 'checked_documents' => 'array'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class, 'admission_period_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    // Acak, agar nomor orang lain tidak bisa ditebak dari nomor sendiri.
    public static function newNumber(): string
    {
        do {
            $number = 'SPMB-'.Str::upper(Str::random(8));
        } while (self::where('registration_number', $number)->exists());

        return $number;
    }

    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['periode'] ?? null, fn (Builder $q, $id) => $q->where('admission_period_id', $id))
            ->when($filter['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filter['cari'] ?? null, function (Builder $q, $cari) {
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%$cari%")
                    ->orWhere('registration_number', 'like', "%$cari%"));
            });
    }
}
