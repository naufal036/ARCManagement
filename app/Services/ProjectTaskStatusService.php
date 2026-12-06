<?php

namespace App\Services;

use App\Models\ProjectTask;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ProjectTaskStatusService
{
    public function displayStatus(ProjectTask $task): string
    {
        $storedStatus = (string) ($task->getAttribute('status') ?? 'pending');

        if (in_array($storedStatus, ['cancelled', 'completed'], true)) {
            return $storedStatus;
        }

        $today = Carbon::now(config('app.timezone'))->startOfDay();

        if (Schema::hasColumn('project_tasks', 'start_date')) {
            $startDate = $task->getAttribute('start_date');

            if ($startDate !== null && Carbon::parse($startDate)->startOfDay()->greaterThan($today)) {
                return 'pending';
            }
        }

        $dueDate = $task->getAttribute('due_date');

        if ($dueDate !== null && Carbon::parse($dueDate)->startOfDay()->lessThan($today)) {
            return 'overdue';
        }

        return 'in_progress';
    }

    public function completionData(ProjectTask $task, int $userId): array
    {
        return $this->optionalColumns([
            'completed_at' => Carbon::now(config('app.timezone')),
            'completed_by' => $userId,
        ]);
    }

    public function cancellationData(ProjectTask $task, int $userId, ?string $reason): array
    {
        return $this->optionalColumns([
            'cancelled_at' => Carbon::now(config('app.timezone')),
            'cancelled_by' => $userId,
            'cancellation_reason' => $reason,
        ]);
    }

    private function optionalColumns(array $data): array
    {
        return array_filter(
            $data,
            fn (mixed $value, string $column): bool => Schema::hasColumn('project_tasks', $column),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
