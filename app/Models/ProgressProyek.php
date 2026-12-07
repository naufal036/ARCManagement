<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgressProyek extends Model
{
    protected $table = 'progress_proyek';

    protected $fillable = [
        'proyek_id',
        'user_id',
        'tanggal_laporan',
        'week_number',
        'planned_percentage',
        'weekly_realization',
        'planned_cumulative_override',
        'actual_cumulative_override',
        'weekly_deviation_override',
        'cumulative_deviation_override',
        'persentase_progress',
        'uraian_pekerjaan',
        'kendala',
        'solusi',
        'catatan',
        'rencana_selanjutnya',
        'drive_url',
        'status_validasi',
        'submitted_at',
        'validated_at',
        'validated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'date',
            'week_number' => 'integer',
            'planned_percentage' => 'decimal:2',
            'weekly_realization' => 'decimal:2',
            'planned_cumulative_override' => 'decimal:2',
            'actual_cumulative_override' => 'decimal:2',
            'weekly_deviation_override' => 'decimal:2',
            'cumulative_deviation_override' => 'decimal:2',
            'persentase_progress' => 'decimal:2',
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    // Relasi dengan model Proyek
    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    // Relasi dengan model User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(
            ProgressDokumentasi::class,
            'progress_proyek_id'
        );
    }
}
