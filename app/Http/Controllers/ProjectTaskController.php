<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectTaskRequest;
use App\Models\ProjectAssignment;
use App\Models\ProjectTask;
use App\Services\ProjectTaskStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProjectTaskController extends Controller
{
    public function __construct(private readonly ProjectTaskStatusService $statusService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProjectTask::class);
        $query = ProjectTask::with(['projectAssignment.proyek', 'projectAssignment.user'])->latest();

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $query->whereHas('projectAssignment', function (Builder $assignmentQuery) use ($request): void {
                $assignmentQuery->where('user_id', $request->user()->getKey());
            });
        }

        $statusFilter = $request->query('status');
        if ($request->filled('status') && $statusFilter !== 'overdue') {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('priority') && Schema::hasColumn('project_tasks', 'priority')) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('project_assignment_id')) {
            $query->where('project_assignment_id', $request->integer('project_assignment_id'));
        }

        if ($statusFilter === 'overdue') {
            $overdueTasks = $query->whereNotIn('status', ['completed', 'cancelled'])->get()
                ->filter(fn (ProjectTask $task): bool => $this->statusService->displayStatus($task) === 'overdue')
                ->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 10;
            $tasks = new LengthAwarePaginator(
                $overdueTasks->forPage($page, $perPage),
                $overdueTasks->count(),
                $perPage,
                $page,
                ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()],
            );
        } else {
            $tasks = $query->paginate(10)->withQueryString();
        }

        $tasks->getCollection()->each(fn (ProjectTask $task) => $task->setAttribute('display_status', $this->statusService->displayStatus($task)));

        return view('project-task.index', [
            'tasks' => $tasks,
            'assignments' => $this->visibleAssignments($request),
            'filters' => $request->only(['status', 'priority', 'project_assignment_id']),
            'scheduleFieldsAvailable' => Schema::hasColumn('project_tasks', 'start_date'),
            'priorityAvailable' => Schema::hasColumn('project_tasks', 'priority'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ProjectTask::class);

        return view('project-task.create', [
            'assignments' => $this->visibleAssignments($request),
            'scheduleFieldsAvailable' => Schema::hasColumn('project_tasks', 'start_date'),
            'priorityAvailable' => Schema::hasColumn('project_tasks', 'priority'),
        ]);
    }

    public function store(ProjectTaskRequest $request)
    {
        Gate::authorize('create', ProjectTask::class);
        $data = $request->validated();
        abort_unless($this->visibleAssignments($request)->contains('id', (int) $data['project_assignment_id']), 403, 'Penugasan proyek tidak dapat digunakan untuk tugas ini.');
        $data['status'] = $data['status'] ?? 'pending';
        $task = ProjectTask::create($data);

        return redirect()->route('project-task.show', $task)->with('success', 'Tugas proyek berhasil ditambahkan.');
    }

    public function show(ProjectTask $projectTask): View
    {
        Gate::authorize('view', $projectTask);
        $projectTask->load(['projectAssignment.proyek', 'projectAssignment.user']);
        $projectTask->setAttribute('display_status', $this->statusService->displayStatus($projectTask));

        return view('project-task.show', [
            'projectTask' => $projectTask,
            'scheduleFieldsAvailable' => Schema::hasColumn('project_tasks', 'start_date'),
            'priorityAvailable' => Schema::hasColumn('project_tasks', 'priority'),
        ]);
    }

    public function edit(ProjectTask $projectTask): View
    {
        Gate::authorize('update', $projectTask);

        return view('project-task.edit', [
            'projectTask' => $projectTask,
            'assignments' => $this->visibleAssignments(request()),
            'scheduleFieldsAvailable' => Schema::hasColumn('project_tasks', 'start_date'),
            'priorityAvailable' => Schema::hasColumn('project_tasks', 'priority'),
        ]);
    }

    public function update(ProjectTaskRequest $request, ProjectTask $projectTask)
    {
        Gate::authorize('update', $projectTask);
        $projectTask->update($request->validated());

        return redirect()->route('project-task.show', $projectTask)->with('success', 'Tugas proyek berhasil diperbarui.');
    }

    public function destroy(ProjectTask $projectTask)
    {
        Gate::authorize('delete', $projectTask);
        $projectTask->delete();

        return redirect()->route('project-task.index')->with('success', 'Tugas proyek berhasil dihapus.');
    }

    public function complete(ProjectTask $projectTask): RedirectResponse
    {
        Gate::authorize('complete', $projectTask);
        abort_if($projectTask->status === 'cancelled', 422, 'Tugas yang dibatalkan tidak dapat diselesaikan.');

        $projectTask->update(array_merge(
            ['status' => 'completed'],
            $this->statusService->completionData($projectTask, (int) request()->user()->getKey()),
        ));

        return back()->with('success', 'Tugas ditandai selesai.');
    }

    public function cancel(Request $request, ProjectTask $projectTask): RedirectResponse
    {
        Gate::authorize('cancel', $projectTask);
        abort_if($projectTask->status === 'completed', 422, 'Tugas yang sudah selesai tidak dapat dibatalkan.');

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $projectTask->update(array_merge(
            ['status' => 'cancelled'],
            $this->statusService->cancellationData($projectTask, (int) $request->user()->getKey(), $validated['reason'] ?? null),
        ));

        return back()->with('success', 'Tugas dibatalkan.');
    }

    private function visibleAssignments(Request $request): Collection
    {
        $query = ProjectAssignment::with(['proyek', 'user'])->orderByDesc('assigned_date');

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $query->where('user_id', $request->user()->getKey());
        }

        return $query->get();
    }
}
