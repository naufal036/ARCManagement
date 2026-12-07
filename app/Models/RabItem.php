<?php

namespace App\Models;

use Database\Factories\RabItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RabItem extends Model
{
    /** @use HasFactory<RabItemFactory> */
    use HasFactory;

    protected $table = 'rab_items';

    protected $fillable = [
        'rab_id',
        'menu_key',
        'uraian_pekerjaan',
        'nominal_biaya',
        'parent_item_id',
        'is_category',
        'volume',
        'satuan',
        'urutan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal_biaya' => 'decimal:2',
            'is_category' => 'boolean',
            'volume' => 'decimal:4',
            'urutan' => 'integer',
        ];
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_item_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_item_id')->orderBy('urutan')->orderBy('id');
    }

    public function weeklyEntries(): HasMany
    {
        return $this->hasMany(KurvaSWeeklyEntry::class, 'rab_item_id');
    }
}
