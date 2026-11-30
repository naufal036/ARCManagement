<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'activity',
        'description',
        'subject_type',
        'subject_id',
        'ip_address',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public static function hasPropertiesColumn(): bool
    {
        return Schema::hasColumn('activity_logs', 'properties');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActivityLabelAttribute(): string
    {
        $activity = (string) $this->activity;

        $translations = [
            'Login' => 'Masuk Sistem',
            'Logout' => 'Keluar Sistem',
            'login' => 'Masuk Sistem',
            'logout' => 'Keluar Sistem',
            'Login Failed' => 'Gagal Masuk Sistem',
            'login_failed' => 'Gagal Masuk Sistem',
            'category_created' => 'Tambah Kategori Dokumen',
            'category_updated' => 'Perbarui Kategori Dokumen',
            'category_deleted' => 'Hapus Kategori Dokumen',
            'document_created' => 'Tambah Dokumen Proyek',
            'document_metadata_updated' => 'Perbarui Dokumen Proyek',
            'document_deleted' => 'Hapus Dokumen Proyek',
            'document_version_uploaded' => 'Unggah Versi Dokumen',
            'document_submitted' => 'Ajukan Pemeriksaan Dokumen',
            'document_review_pass' => 'Dokumen Lolos Pemeriksaan',
            'document_review_revision_required' => 'Dokumen Perlu Revisi',
            'document_review_rejected' => 'Dokumen Ditolak',
            'document_finalized' => 'Finalisasi Dokumen',
        ];

        if (isset($translations[$activity])) {
            return $translations[$activity];
        }

        return match (true) {
            str_starts_with($activity, 'Update ') => 'Perbarui '.substr($activity, 7),
            str_starts_with($activity, 'Create ') => 'Tambah '.substr($activity, 7),
            str_starts_with($activity, 'Delete ') => 'Hapus '.substr($activity, 7),
            str_starts_with($activity, 'Restore ') => 'Pulihkan '.substr($activity, 8),
            default => $activity,
        };
    }

    public static function record(
        string $activity,
        ?string $description = null,
        ?Model $subject = null,
        ?int $userId = null,
        array $properties = []
    ): void {
        $actorId = $userId ?? Auth::id();

        if (! $actorId) {
            return;
        }

        $attributes = [
            'user_id' => $actorId,
            'activity' => $activity,
            'description' => $description,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()->ip(),
        ];
        if (static::hasPropertiesColumn()) {
            $attributes['properties'] = $properties === [] ? null : $properties;
        }

        static::create($attributes);
    }
}
