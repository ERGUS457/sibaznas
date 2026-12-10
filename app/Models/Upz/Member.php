<?php

namespace App\Models\Upz;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'upz_profile_id',
        'name',
        'position',
        'phone',
        'email',
        'address',
        'start_date',
        'end_date',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function upzProfile(): BelongsTo
    {
        return $this->belongsTo(UpzProfile::class);
    }

    /**
     * Status kepengurusan: Aktif / Selesai (masa jabatan lewat) / Nonaktif.
     */
    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return 'Selesai';
        }

        return 'Aktif';
    }

    public function scopeActive($query)
    {
        // Postgres boolean + PDO emulate prepares: where('is_active', true) binds 1 -> 42883. Pakai RAW TRUE.
        return $query->whereRaw('"is_active" = TRUE');
    }
}
