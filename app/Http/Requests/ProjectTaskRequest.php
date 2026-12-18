<?php

namespace App\Http\Requests;

use App\Models\ProjectTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProjectTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('projectTask') ?? $this->route('project_task');

        return $this->user()?->can(
            $task instanceof ProjectTask ? 'update' : 'create',
            $task instanceof ProjectTask ? $task : ProjectTask::class,
        ) ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'project_assignment_id' => ['required', 'integer', 'exists:project_assignments,id'],
            'task_name' => ['required', 'string', 'max:255'],
            'task_description' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
        ];

        $task = $this->route('projectTask') ?? $this->route('project_task');
        $rules['status'] = $task instanceof ProjectTask
            ? ['sometimes', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])]
            : ['sometimes', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])];

        if (Schema::hasColumn('project_tasks', 'start_date')) {
            $rules['start_date'] = ['required', 'date'];
            $rules['due_date'][] = 'after_or_equal:start_date';
        }

        if (Schema::hasColumn('project_tasks', 'priority')) {
            $rules['priority'] = ['required', Rule::in(['low', 'medium', 'high'])];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'project_assignment_id.required' => 'Penugasan proyek wajib dipilih.',
            'project_assignment_id.exists' => 'Penugasan proyek yang dipilih tidak tersedia.',
            'task_name.required' => 'Nama tugas wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Tanggal mulai tidak valid.',
            'due_date.required' => 'Deadline wajib diisi.',
            'due_date.date' => 'Deadline tidak valid.',
            'due_date.after_or_equal' => 'Deadline tidak boleh sebelum tanggal mulai.',
            'priority.required' => 'Prioritas wajib dipilih.',
            'priority.in' => 'Prioritas tugas tidak valid.',
            'status.in' => 'Status tugas tidak valid.',
        ];
    }
}
