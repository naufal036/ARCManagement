<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KategoriDokumen extends Model
{
    use HasFactory;

    protected $table = 'kategori_dokumen';

    protected $fillable = [
        'kode_kategori',
        'parent_id',
        'nama_kategori',
        'deskripsi',
        'status',
        'template_path',
        'template_name',
        'template_mime',
        'template_size',
    ];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return ['template_size' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            foreach (['kode_kategori', 'parent_id', 'status'] as $column) {
                if (! Schema::hasColumn('kategori_dokumen', $column)) {
                    $category->offsetUnset($column);
                }
            }
        });

        static::creating(function (self $category): void {
            if (Schema::hasColumn('kategori_dokumen', 'kode_kategori')) {
                $category->kode_kategori ??= 'KAT-'.Str::ulid();
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return Schema::hasColumn('kategori_dokumen', 'status')
            ? $query->where('status', 'active')
            : $query;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('nama_kategori');
    }

    public function dokumenProyek(): HasMany
    {
        return $this->hasMany(DokumenProyek::class, 'kategori_dokumen_id');
    }
}
