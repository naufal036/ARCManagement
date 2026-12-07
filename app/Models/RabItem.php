<?php

namespace App\Models;

use Database\Factories\RabItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'urutan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nominal_biaya' => 'decimal:2',
            'urutan' => 'integer',
        ];
    }

    public function rab(): BelongsTo
    {
        return $this->belongsTo(Rab::class);
    }
}
