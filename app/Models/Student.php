<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ClassHistory::class)->latest('id');
    }

    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['cari'] ?? null, function (Builder $q, string $cari) {
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%$cari%")
                    ->orWhere('nis', 'like', "%$cari%")
                    ->orWhere('nisn', 'like', "%$cari%"));
            })
            ->when($filter['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filter['kelas'] ?? null, function (Builder $q, string $kelas) {
                $q->whereHas('histories', fn (Builder $h) => $h->where('classroom_id', $kelas)->whereNull('left_at'));
            });
    }

    public function leaveClass(): void
    {
        $this->histories()->whereNull('left_at')->update(['left_at' => today()]);
    }
}
