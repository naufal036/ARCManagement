<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectAssignment extends Model
{
    use HasFactory;

    protected $table = 'project_assignments';

    protected $fillable = [
        'project_id',
        'user_id',
        'external_member_id',
        'role_in_project',
        'assigned_date',
        'status',
        'npwp_path',
        'npwp_file_name',
        'skk_path',
        'skk_file_name',
    ];

    protected function casts(): array
    {
        return [
            'assigned_date' => 'date',
        ];
    }

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function externalMember(): BelongsTo
    {
        return $this->belongsTo(ExternalTeamMember::class, 'external_member_id');
    }

    public function memberName(): string
    {
        return $this->user?->name ?? $this->externalMember?->name ?? '-';
    }

    public function memberType(): string
    {
        return $this->user_id !== null ? 'Internal' : 'Eksternal';
    }

    public function projectTasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }
}
