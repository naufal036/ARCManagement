<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanPengawasan extends Model
{
    protected $fillable = ['proyek_id', 'user_id', 'nama_laporan', 'laporan_ke', 'periode_mulai', 'periode_selesai', 'jenis_laporan', 'physical_progress', 'schedule_progress', 'nama_pengawas', 'rencana_kegiatan', 'kegiatan_selesai', 'issues', 'recommendations', 'materials_equipment', 'catatan', 'inspection_checklist', 'safety_checklist', 'quality_checklist', 'cleanliness_checklist', 'photo_references', 'status', 'submitted_at'];

    protected function casts(): array
    {
        return ['periode_mulai' => 'date', 'periode_selesai' => 'date', 'physical_progress' => 'decimal:2', 'schedule_progress' => 'decimal:2', 'inspection_checklist' => 'array', 'safety_checklist' => 'array', 'quality_checklist' => 'array', 'cleanliness_checklist' => 'array', 'photo_references' => 'array', 'submitted_at' => 'datetime'];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')
            ->where('subject_type', class_basename(self::class))
            ->latest('created_at')
            ->latest('id');
    }
}
