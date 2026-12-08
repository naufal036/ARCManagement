<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectAssignmentRequest;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProjectAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProjectAssignment::class);
        $filters = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:proyek,id'],
            'status' => ['nullable', 'in:active,completed,cancelled'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);
        $selectedProject = null;
        if ($filters['project_id'] ?? null) {
            $selectedProject = $this->visibleProjects($request)->firstWhere('id', (int) $filters['project_id']);
            abort_unless($selectedProject !== null, 403, 'Anda tidak memiliki akses ke proyek ini.');
            Gate::authorize('view', $selectedProject);
        }

        $query = ProjectAssignment::query()
            ->with(['proyek', 'user'])
            ->when($selectedProject !== null, fn ($assignmentQuery) => $assignmentQuery->whereBelongsTo($selectedProject, 'proyek'))
            ->latest();

        if ($request->user()?->role?->name === 'Pengawas Lapangan' && $selectedProject === null) {
            $query->where('user_id', $request->user()->getKey());
        }

        if (($filters['project_id'] ?? null) && $selectedProject === null) {
            $query->where('project_id', (int) $filters['project_id']);
        }

        if ($filters['search'] ?? null) {
            $search = trim((string) $filters['search']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('role_in_project', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('proyek', fn ($projectQuery) => $projectQuery->where('nama_proyek', 'like', '%'.$search.'%')->orWhere('kode_proyek', 'like', '%'.$search.'%'));
            });
        }

        if (($filters['status'] ?? null) && Schema::hasColumn('project_assignments', 'status')) {
            $query->where('status', $filters['status']);
        }

        return view('project-assignment.index', [
            'assignments' => $query->paginate(10)->withQueryString(),
            'proyeks' => $this->visibleProjects($request),
            'selectedProject' => $selectedProject,
            'filters' => $filters,
            'assignmentStatusAvailable' => Schema::hasColumn('project_assignments', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ProjectAssignment::class);
        $proyeks = $this->visibleProjects($request);
        $users = User::orderBy('name')->get();

        return view('project-assignment.create', compact('proyeks', 'users'));
    }

    public function store(ProjectAssignmentRequest $request)
    {
        Gate::authorize('create', ProjectAssignment::class);
        $validated = $request->validated();
        $status = $validated['status'] ?? 'active';

        if ($status === 'active') {
            if (DB::getDriverName() === 'sqlite') {
                $alreadyAssigned = ProjectAssignment::query()
                    ->where('project_id', $validated['project_id'])
                    ->where('user_id', $validated['user_id'])
                    ->where('status', 'active')
                    ->exists();

                if ($alreadyAssigned) {
                    return back()
                        ->withInput()
                        ->withErrors(['user_id' => 'Pengguna sudah terdaftar aktif pada proyek ini.']);
                }

                $assignment = ProjectAssignment::create($validated);

                return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
            }

            try {
                // Memanggil Stored Procedure `sp_tambah_penugasan_tim` (START TRANSACTION -> Validasi -> COMMIT/ROLLBACK)
                DB::statement('CALL sp_tambah_penugasan_tim(?, ?, ?, ?, ?)', [
                    (int) $validated['project_id'],
                    (int) $validated['user_id'],
                    $validated['role_in_project'] ?? null,
                    $validated['assigned_date'] ?? now()->toDateString(),
                    Auth::id(),
                ]);
            } catch (QueryException $exception) {
                if (str_contains($exception->getMessage(), 'Pengguna sudah terdaftar aktif pada proyek ini')) {
                    return back()
                        ->withInput()
                        ->withErrors(['user_id' => 'Pengguna sudah terdaftar aktif pada proyek ini.']);
                }

                throw $exception;
            }

            $assignment = ProjectAssignment::query()
                ->where('project_id', $validated['project_id'])
                ->where('user_id', $validated['user_id'])
                ->latest('id')
                ->firstOrFail();

            return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
        }

        $assignment = ProjectAssignment::create($validated);

        return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
    }

    public function show(ProjectAssignment $projectAssignment): View
    {
        Gate::authorize('view', $projectAssignment);
        $projectAssignment->load(['proyek', 'user', 'projectTasks']);

        return view('project-assignment.show', compact('projectAssignment'));
    }

    public function edit(Request $request, ProjectAssignment $projectAssignment): View
    {
        Gate::authorize('update', $projectAssignment);
        $proyeks = $this->visibleProjects($request);
        $users = User::orderBy('name')->get();

        return view('project-assignment.edit', compact('projectAssignment', 'proyeks', 'users'));
    }

    public function update(ProjectAssignmentRequest $request, ProjectAssignment $projectAssignment)
    {
        Gate::authorize('update', $projectAssignment);
        $projectAssignment->update($request->validated());

        return redirect()->route('project-assignment.show', $projectAssignment)->with('success', 'Penugasan tim berhasil diperbarui.');
    }

    public function destroy(ProjectAssignment $projectAssignment)
    {
        Gate::authorize('delete', $projectAssignment);
        $projectAssignment->delete();

        return redirect()->route('project-assignment.index')->with('success', 'Penugasan tim berhasil dihapus.');
    }

    private function visibleProjects(Request $request): Collection
    {
        $query = Proyek::query()->orderBy('nama_proyek');

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $query->whereIn('id', ProjectAssignment::query()->where('user_id', $request->user()->getKey())->select('project_id'));
        }

        return $query->get();
    }
}
