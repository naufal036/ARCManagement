<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
        'nama_role',
    ];

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['nama_role'] = $value;
    }

    public function setNamaRoleAttribute(?string $value): void
    {
        $this->attributes['nama_role'] = $value;
    }

    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama_role'] ?? null;
    }

    public function getNamaRoleAttribute(): ?string
    {
        return $this->attributes['nama_role'] ?? null;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
