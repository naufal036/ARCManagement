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
