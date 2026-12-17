<?php

namespace App\Models;

use Database\Factories\RabFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rab extends Model
{
    /** @use HasFactory<RabFactory> */
    use HasFactory;

    protected $table = 'rabs';

    protected $fillable = [
        'proyek_id',
        'status_pengajuan',
        'status_validasi',
        'catatan_validasi',
        'created_by',
        'updated_by',
        'submitted_by',
        'validated_by',
        'submitted_at',
        'validated_at',
        'recipient_id',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RabItem::class)->orderBy('urutan')->orderBy('id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_id'); }

    public function workflowHistory(): HasMany { return $this->hasMany(RabWorkflowHistory::class)->latest(); }
}
