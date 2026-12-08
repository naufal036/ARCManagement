<?php

namespace App\Http\Requests;

use App\Models\ProjectAssignment;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProjectAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('projectAssignment') ?? $this->route('project_assignment');

        return $this->user()?->can(
            $assignment instanceof ProjectAssignment ? 'update' : 'create',
            $assignment instanceof ProjectAssignment ? $assignment : ProjectAssignment::class,
        ) ?? false;
    }

    public function rules(): array
    {
        $assignment = $this->route('projectAssignment') ?? $this->route('project_assignment');
        $hasStatus = Schema::hasColumn('project_assignments', 'status');
        $isActive = ! $hasStatus || $this->input('status', $assignment instanceof ProjectAssignment ? $assignment->status : 'active') === 'active';
        $userRules = ['exists:users,id'];

        if ($isActive) {
            $uniqueRule = Rule::unique('project_assignments', 'user_id')
                ->where(fn (Builder $query) => $query->where('project_id', $this->input('project_id')));

            if ($hasStatus) {
                $uniqueRule->where('status', 'active');
            }

            if ($assignment instanceof ProjectAssignment) {
                $uniqueRule->ignore($assignment->getKey());
            }

            $userRules[] = $uniqueRule;
        }

        $rules = [
            'project_id' => ['required', 'integer', 'exists:proyek,id'],
            'user_id' => array_merge(['required', 'integer'], $userRules),
            'role_in_project' => ['required', 'string', 'max:255'],
            'assigned_date' => ['required', 'date'],
        ];

        if ($hasStatus) {
            $rules['status'] = ['required', Rule::in(['active', 'completed', 'cancelled'])];
        }

        foreach (['npwp', 'skk'] as $document) {
            $rules[$document] = ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'project_id.required' => 'Proyek wajib dipilih.',
            'project_id.exists' => 'Proyek yang dipilih tidak tersedia.',
            'user_id.required' => 'Anggota wajib dipilih.',
            'user_id.exists' => 'Anggota tidak tersedia atau sudah memiliki penugasan aktif di proyek ini.',
            'user_id.unique' => 'Anggota sudah memiliki penugasan aktif di proyek ini.',
            'role_in_project.required' => 'Posisi di proyek wajib diisi.',
            'assigned_date.required' => 'Tanggal penugasan wajib diisi.',
            'assigned_date.date' => 'Tanggal penugasan tidak valid.',
            'status.required' => 'Status penugasan wajib dipilih.',
            'status.in' => 'Status penugasan tidak valid.',
        ];
    }
}
