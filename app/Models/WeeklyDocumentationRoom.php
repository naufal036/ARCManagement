<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyDocumentationRoom extends Model
{
    protected $fillable = [
        'weekly_documentation_id',
        'name',
        'created_by',
    ];

    public function weeklyDocumentation(): BelongsTo
    {
        return $this->belongsTo(WeeklyDocumentation::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(WeeklyDocumentationPhoto::class, 'weekly_documentation_room_id')
            ->orderByRaw('COALESCE(slot_index, 999) asc')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function uploadedPhotosCount(): int
    {
        return $this->photos
            ->filter(fn (WeeklyDocumentationPhoto $photo): bool => filled($photo->path))
            ->count();
    }

    public function statusLabel(): string
    {
        $count = $this->uploadedPhotosCount();
        if ($count === 0) {
            return 'Belum Ada Foto';
        }
        if ($count >= 4) {
            return 'Lengkap';
        }

        return 'Belum Lengkap';
    }
}
