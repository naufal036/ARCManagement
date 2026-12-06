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
            'persentase_progress' => 'decimal:2',
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    // Relasi dengan model Proyek
    public function proyek()
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    // Relasi dengan model User
    public function user()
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
