<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KurvaSWeeklyEntry extends Model
{
    protected $table = 'kurva_s_weekly_entries';

    protected $fillable = [
        'proyek_id',
        'rab_item_id',
        'week_number',
        'planned_percentage',
        'actual_percentage',
        'note',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
            'planned_percentage' => 'decimal:4',
            'actual_percentage' => 'decimal:4',
        ];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function rabItem(): BelongsTo
    {
        return $this->belongsTo(RabItem::class, 'rab_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
