<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectAssignmentRequest;
use App\Models\ProjectAssignment;
use App\Models\ExternalTeamMember;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            ->with(['proyek', 'user', 'externalMember'])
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
                    ->orWhereHas('externalMember', fn ($memberQuery) => $memberQuery->where('name', 'like', '%'.$search.'%')->orWhere('expertise', 'like', '%'.$search.'%'))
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
        $externalMembers = Schema::hasTable('external_team_members') ? ExternalTeamMember::orderBy('name')->get() : collect();

        return view('project-assignment.create', compact('proyeks', 'users', 'externalMembers'));
    }

    public function store(ProjectAssignmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProjectAssignment::class);
        $validated = $request->validated();
        $validated = $this->resolveMember($validated);
        $status = $validated['status'] ?? 'active';

        if ($status === 'active' && ($validated['external_member_id'] ?? null) === null) {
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

                $assignment = ProjectAssignment::create($this->withoutDocuments($validated));
                $assignment->update($this->documentPayload($validated, $assignment));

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

            $assignment->update($this->documentPayload($validated, $assignment));

            return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
        }

        if ($status === 'active' && ($validated['external_member_id'] ?? null) !== null) {
            $alreadyAssigned = ProjectAssignment::query()
                ->where('project_id', $validated['project_id'])
                ->where('external_member_id', $validated['external_member_id'])
                ->where('status', 'active')
                ->exists();
            if ($alreadyAssigned) {
                return back()->withInput()->withErrors(['external_name' => 'Anggota eksternal sudah terdaftar aktif pada proyek ini.']);
            }
            $assignment = ProjectAssignment::create($this->withoutDocuments($validated));
            $assignment->update($this->documentPayload($validated, $assignment));
            return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
        }

        $assignment = ProjectAssignment::create($this->withoutDocuments($validated));
        $assignment->update($this->documentPayload($validated, $assignment));

        return redirect()->route('project-assignment.show', $assignment)->with('success', 'Penugasan tim berhasil ditambahkan.');
    }

    public function show(ProjectAssignment $projectAssignment): View
    {
        Gate::authorize('view', $projectAssignment);
        $projectAssignment->load(['proyek', 'user', 'externalMember', 'projectTasks']);

        return view('project-assignment.show', compact('projectAssignment'));
    }

    public function edit(Request $request, ProjectAssignment $projectAssignment): View
    {
        Gate::authorize('update', $projectAssignment);
        $proyeks = $this->visibleProjects($request);
        $users = User::orderBy('name')->get();
        $externalMembers = Schema::hasTable('external_team_members') ? ExternalTeamMember::orderBy('name')->get() : collect();

        return view('project-assignment.edit', compact('projectAssignment', 'proyeks', 'users', 'externalMembers'));
    }

    public function update(ProjectAssignmentRequest $request, ProjectAssignment $projectAssignment): RedirectResponse
    {
        Gate::authorize('update', $projectAssignment);
        $validated = $request->validated();
        $validated = $this->resolveMember($validated);
        $oldPaths = [];
        foreach (['npwp', 'skk'] as $document) {
            if ($request->hasFile($document)) {
                $oldPaths[] = $projectAssignment->{$document.'_path'};
            }
        }
        $projectAssignment->update($this->withoutDocuments($validated));
        $projectAssignment->update($this->documentPayload($validated, $projectAssignment));
        if ($oldPaths !== []) {
            Storage::disk('local')->delete(array_filter($oldPaths));
        }

        return redirect()->route('project-assignment.show', $projectAssignment)->with('success', 'Penugasan tim berhasil diperbarui.');
    }

    public function destroy(ProjectAssignment $projectAssignment): RedirectResponse
    {
        Gate::authorize('delete', $projectAssignment);
        Storage::disk('local')->delete(array_filter([
            $projectAssignment->npwp_path,
            $projectAssignment->skk_path,
        ]));
        $projectAssignment->delete();

        return redirect()->route('project-assignment.index')->with('success', 'Penugasan tim berhasil dihapus.');
    }

    public function viewDocument(ProjectAssignment $projectAssignment, string $document): BinaryFileResponse
    {
        Gate::authorize('view', $projectAssignment);
        $path = $this->documentPath($projectAssignment, $document);
        $disk = Storage::disk('local');
        abort_unless($path !== null && $disk->exists($path), 404);

        return response()->file($disk->path($path));
    }

    public function downloadDocument(ProjectAssignment $projectAssignment, string $document): StreamedResponse
    {
        Gate::authorize('view', $projectAssignment);
        $path = $this->documentPath($projectAssignment, $document);
        $disk = Storage::disk('local');
        abort_unless($path !== null && $disk->exists($path), 404);

        $name = $document === 'npwp' ? $projectAssignment->npwp_file_name : $projectAssignment->skk_file_name;

        return $disk->download($path, $name ?: $document.'.pdf');
    }

    private function visibleProjects(Request $request): Collection
    {
        $query = Proyek::query()->orderBy('nama_proyek');

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $query->whereIn('id', ProjectAssignment::query()->where('user_id', $request->user()->getKey())->select('project_id'));
        }

        return $query->get();
    }

    /** @param array<string, mixed> $validated */
    private function withoutDocuments(array $validated): array
    {
        return array_diff_key($validated, array_flip(['npwp', 'skk', 'member_type', 'external_name', 'external_phone', 'external_email', 'external_expertise', 'external_notes']));
    }

    /** @param array<string, mixed> $validated */
    private function resolveMember(array $validated): array
    {
        if (($validated['member_type'] ?? 'internal') !== 'external') {
            $validated['external_member_id'] = null;
            return $validated;
        }

        abort_unless(Schema::hasTable('external_team_members'), 503, 'Migration anggota eksternal belum diterapkan pada database.');
        $member = ! empty($validated['external_member_id'])
            ? ExternalTeamMember::query()->findOrFail($validated['external_member_id'])
            : ExternalTeamMember::query()->where('name', trim((string) $validated['external_name']))
                ->when($validated['external_email'] ?? null, fn ($query, $email) => $query->where('email', $email))->first();

        if ($member === null) {
            $member = ExternalTeamMember::create([
                'name' => trim((string) $validated['external_name']),
                'phone' => $validated['external_phone'] ?? null,
                'email' => $validated['external_email'] ?? null,
                'expertise' => $validated['external_expertise'] ?? null,
                'notes' => $validated['external_notes'] ?? null,
            ]);
        } elseif (! empty($validated['external_name'])) {
            $member->update([
                'name' => trim((string) $validated['external_name']),
                'phone' => $validated['external_phone'] ?? $member->phone,
                'email' => $validated['external_email'] ?? $member->email,
                'expertise' => $validated['external_expertise'] ?? $member->expertise,
                'notes' => $validated['external_notes'] ?? $member->notes,
            ]);
        }

        $validated['user_id'] = null;
        $validated['external_member_id'] = $member->getKey();
        return $validated;
    }

    /** @param array<string, mixed> $validated */
    private function documentPayload(array $validated, ProjectAssignment $assignment): array
    {
        $payload = [];
        foreach (['npwp', 'skk'] as $document) {
            /** @var UploadedFile|null $file */
            $file = $validated[$document] ?? null;
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->storeAs(
                'project-assignments/'.$assignment->getKey(),
                Str::uuid().'.'.$file->getClientOriginalExtension(),
                'local',
            );
            $payload[$document.'_path'] = $path;
            $payload[$document.'_file_name'] = Str::substr(basename($file->getClientOriginalName()), 0, 255);
        }

        return $payload;
    }

    private function documentPath(ProjectAssignment $assignment, string $document): ?string
    {
        abort_unless(in_array($document, ['npwp', 'skk'], true), 404);
        $path = $assignment->{$document.'_path'};
        abort_unless(
            $path === null
                || (str_starts_with($path, 'project-assignments/'.$assignment->getKey().'/') && ! str_contains($path, '..')),
            404,
        );

        return $path;
    }
}
