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

    protected function prepareForValidation(): void
    {
        $assignment = $this->route('projectAssignment') ?? $this->route('project_assignment');
        $memberType = $this->input('member_type', $assignment?->external_member_id ? 'external' : 'internal');

        $this->merge([
            'member_type' => $memberType,
            'user_id' => $memberType === 'external' ? null : $this->input('user_id'),
        ]);
    }

    public function rules(): array
    {
        $assignment = $this->route('projectAssignment') ?? $this->route('project_assignment');
        $hasStatus = Schema::hasColumn('project_assignments', 'status');
        $memberType = $this->input('member_type', 'internal');
        $isActive = ! $hasStatus || $this->input('status', $assignment instanceof ProjectAssignment ? $assignment->status : 'active') === 'active';
        $userRules = ['exists:users,id'];
        $externalMemberRules = ['exists:external_team_members,id'];

        if ($isActive) {
            $memberColumn = $memberType === 'external' ? 'external_member_id' : 'user_id';
            $uniqueRule = Rule::unique('project_assignments', $memberColumn)
                ->where(fn (Builder $query) => $query->where('project_id', $this->input('project_id')));

            if ($hasStatus) {
                $uniqueRule->where('status', 'active');
            }

            if ($assignment instanceof ProjectAssignment) {
                $uniqueRule->ignore($assignment->getKey());
            }

            if ($memberType === 'external') {
                $externalMemberRules[] = $uniqueRule;
            } else {
                $userRules[] = $uniqueRule;
            }
        }

        $rules = [
            'project_id' => ['required', 'integer', 'exists:proyek,id'],
            'member_type' => ['required', Rule::in(['internal', 'external'])],
            'user_id' => ['nullable', 'integer', 'required_if:member_type,internal', ...$userRules],
            'external_member_id' => ['nullable', 'integer', ...$externalMemberRules],
            'external_name' => ['nullable', 'string', 'max:255', 'required_if:member_type,external'],
            'external_phone' => ['nullable', 'string', 'max:30'],
            'external_email' => ['nullable', 'email', 'max:255'],
            'external_expertise' => ['nullable', 'string', 'max:255'],
            'external_notes' => ['nullable', 'string', 'max:5000'],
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
