<?php

namespace App\Http\Controllers;

use App\Models\ProgressDokumentasi;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Services\ProgressAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProgressProyekController extends Controller
{
    public function __construct(private readonly ProgressAnalyticsService $analytics) {}

    public function index(Request $request): View|RedirectResponse
    {
        $projects = $this->accessibleProjects();
        if (! $request->filled('project_id')) {
            return redirect()->route('project-selection.index', 'progress-perencanaan');
        }

        $filters = $request->validate([
            'project_id' => ['required', 'integer'],
            'search' => ['nullable', 'string', 'max:150'],
            'status_validasi' => ['nullable', 'in:draft,submitted,approved,revision_required'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
            'sort' => ['nullable', 'in:tanggal_laporan,persentase_progress,created_at'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);
        $selectedProject = $projects->firstWhere('id', (int) $filters['project_id']);
        abort_unless($selectedProject !== null, 403, 'Anda tidak memiliki akses ke proyek ini.');
        Gate::authorize('view', $selectedProject);

        $sort = $filters['sort'] ?? 'tanggal_laporan';
        $direction = $filters['direction'] ?? 'desc';
        $progressQuery = ProgressProyek::with(['user', 'proyek'])
            ->where('proyek_id', $selectedProject->id)
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(function (Builder $nested) use ($search): void {
                $nested->where('uraian_pekerjaan', 'like', '%'.$search.'%')->orWhere('kendala', 'like', '%'.$search.'%')->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
            }))
            ->when(($filters['status_validasi'] ?? null) && Schema::hasColumn('progress_proyek', 'status_validasi'), fn (Builder $query, string $status): Builder => $query->where('status_validasi', $status))
            ->when($filters['period_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('tanggal_laporan', '>=', $date))
            ->when($filters['period_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('tanggal_laporan', '<=', $date))
            ->orderBy($sort, $direction);
        $sCurve = $this->analytics->forProject($selectedProject);
        $progressProyek = $progressQuery->paginate(12)->withQueryString();
        $progressProyek->getCollection()->transform(function (ProgressProyek $progress) use ($sCurve): ProgressProyek {
            $week = collect($sCurve['weeks'])->first(fn (array $item): bool => $item['report']?->getKey() === $progress->getKey());
            $progress->setAttribute('weekly_number', $week['number'] ?? null);
            $progress->setAttribute('weekly_start', $week['start'] ?? null);
            $progress->setAttribute('weekly_end', $week['end'] ?? null);
            $progress->setAttribute('weekly_planned', $week['planned'] ?? null);
            $progress->setAttribute('weekly_actual', $week['actual'] ?? (float) $progress->persentase_progress);
            $progress->setAttribute('weekly_deviation', $week['deviation'] ?? null);

            return $progress;
        });

        return view('progress-proyek.index', [
            'progressProyek' => $progressProyek,
            'proyeks' => $projects,
            'selectedProject' => $selectedProject,
            'sCurve' => $sCurve,
            'filters' => $filters,
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', ProgressProyek::class);
        if (! $request->filled('project_id')) {
            return redirect()->route('project-selection.index', 'progress-perencanaan');
        }
        $project = $this->accessibleProjects()->firstWhere('id', $request->integer('project_id'));
        abort_unless($project !== null, 403, 'Anda tidak memiliki akses ke proyek ini.');

        return view('progress-proyek.create', [
            'proyeks' => collect([$project]),
            'project' => $project,
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ProgressProyek::class);

        $driveUrlAvailable = Schema::hasColumn('progress_proyek', 'drive_url');
        $rules = [
            'proyek_id' => 'required|exists:proyek,id',
            'tanggal_laporan' => 'required|date',
            'persentase_progress' => 'required|numeric|min:0|max:100',
            'uraian_pekerjaan' => 'required|string',
            'kendala' => 'nullable|string',
            'solusi' => 'nullable|string',
            'catatan' => 'nullable|string',
            'rencana_selanjutnya' => 'nullable|string',
            'action' => ['nullable', 'in:draft,submit'],
        ];
        if ($driveUrlAvailable) {
            $rules['drive_url'] = ['nullable', 'url', 'max:2048'];
        }
        $validated = $request->validate($rules);

        $this->authorizeProject((int) $validated['proyek_id']);
        $project = Proyek::findOrFail($validated['proyek_id']);
        $reportDate = CarbonImmutable::parse($validated['tanggal_laporan']);
        $this->ensureDateWithinProject($project, $reportDate);
        $validated['user_id'] = Auth::id();
        $action = $validated['action'] ?? 'draft';
        unset($validated['action']);

        if (! $driveUrlAvailable) {
            unset($validated['drive_url']);
        }
        $validated = $this->applyWorkflowState($validated, $action);
        $progress = DB::transaction(function () use ($validated, $project, $reportDate): ProgressProyek {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($project->getKey());
            $this->ensureUniquePeriod($lockedProject, $reportDate);
            $this->ensureCumulativeProgress($lockedProject, (float) $validated['persentase_progress']);

            return ProgressProyek::create($validated);
        });

        $redirect = redirect()
            ->route('progress-proyek.show', $progress->id)
            ->with('success', $action === 'submit' ? 'Laporan progress berhasil diajukan.' : 'Laporan progress disimpan sebagai draft.');
        if (! $driveUrlAvailable) {
            $redirect->with('warning', 'Link Google Drive belum disimpan karena kolom drive_url belum tersedia pada schema database.');
        }

        return $redirect;
    }

    public function show(ProgressProyek $progressProyek): View
    {
        $this->authorizeProgress($progressProyek);
        $progress = $progressProyek->load([
            'user',
            'proyek',
            'dokumentasi' => fn ($query) => $query->latest(),
        ]);

        return view('progress-proyek.show', [
            'progress' => $progress,
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
            'sCurve' => $this->analytics->forProject($progress->proyek),
        ]);
    }

    public function edit(ProgressProyek $progressProyek): View
    {
        Gate::authorize('update', $progressProyek);
        $this->authorizeProgress($progressProyek);

        return view('progress-proyek.edit', [
            'progress' => $progressProyek->load(['user', 'proyek']),
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
        ]);
    }

    public function update(Request $request, ProgressProyek $progressProyek): RedirectResponse
    {
        Gate::authorize('update', $progressProyek);

        $driveUrlAvailable = Schema::hasColumn('progress_proyek', 'drive_url');
        $rules = [
            'tanggal_laporan' => ['required', 'date'],
            'persentase_progress' => ['required', 'numeric', 'min:0', 'max:100'],
            'uraian_pekerjaan' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'solusi' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'rencana_selanjutnya' => ['nullable', 'string'],
            'action' => ['nullable', 'in:draft,submit'],
        ];
        if ($driveUrlAvailable) {
            $rules['drive_url'] = ['nullable', 'url', 'max:2048'];
        }
        $validated = $request->validate($rules);

        $this->authorizeProgress($progressProyek);
        $project = $progressProyek->proyek;
        $reportDate = CarbonImmutable::parse($validated['tanggal_laporan']);
        $this->ensureDateWithinProject($project, $reportDate);
        $action = $validated['action'] ?? 'draft';
        unset($validated['action']);
        unset($validated['drive_url']);
        if ($driveUrlAvailable) {
            $validated['drive_url'] = $request->input('drive_url');
        }
        $workflowData = $this->applyWorkflowState($validated, $action);
        DB::transaction(function () use ($progressProyek, $project, $reportDate, $workflowData): void {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($project->getKey());
            $this->ensureUniquePeriod($lockedProject, $reportDate, $progressProyek->getKey());
            $this->ensureCumulativeProgress($lockedProject, (float) $workflowData['persentase_progress'], $progressProyek->getKey());
            $progressProyek->fill($workflowData);
            $progressProyek->save();
        });

        $redirect = redirect()
            ->route('progress-proyek.show', $progressProyek)
            ->with('success', $action === 'submit' ? 'Laporan progress berhasil diajukan.' : 'Draft progress berhasil diperbarui.');
        if (! $driveUrlAvailable) {
            $redirect->with('warning', 'Link Google Drive belum disimpan karena kolom drive_url belum tersedia pada schema database.');
        }

        return $redirect;
    }

    public function submit(ProgressProyek $progressProyek): RedirectResponse
    {
        abort_unless(Schema::hasColumn('progress_proyek', 'status_validasi'), 503, 'Workflow validasi belum tersedia karena migration workflow belum dijalankan.');
        Gate::authorize('submit', $progressProyek);
        $progressProyek->update($this->applyWorkflowState([], 'submit'));

        return back()->with('success', 'Laporan progress berhasil diajukan untuk validasi.');
    }

    public function review(Request $request, ProgressProyek $progressProyek): RedirectResponse
    {
        abort_unless(Schema::hasColumn('progress_proyek', 'status_validasi'), 503, 'Workflow validasi belum tersedia karena migration workflow belum dijalankan.');
        Gate::authorize('review', $progressProyek);
        $validated = $request->validate(['status_validasi' => ['required', 'in:approved,revision_required']]);
        $progressProyek->update($validated + ['validated_at' => now(), 'validated_by' => $request->user()->getKey()]);

        return back()->with('success', $validated['status_validasi'] === 'approved' ? 'Laporan progress disetujui.' : 'Laporan progress dikembalikan untuk perbaikan.');
    }

    public function destroy(ProgressProyek $progressProyek): RedirectResponse
    {
        Gate::authorize('delete', $progressProyek);
        $this->authorizeProgress($progressProyek);
        $projectId = $progressProyek->proyek_id;
        $disk = Storage::disk('local');
        $directory = 'progress-dokumentasi/'.$progressProyek->getKey().'/';
        $paths = $progressProyek->dokumentasi()
            ->pluck('path_file')
            ->filter(fn (string $path): bool => Str::startsWith($path, $directory))
            ->values()
            ->all();

        DB::transaction(function () use ($progressProyek): void {
            $progressProyek->delete();
        });

        if ($paths !== [] && ! $disk->delete($paths)) {
            Log::warning('Sebagian file dokumentasi gagal dihapus.', [
                'progress_proyek_id' => $progressProyek->getKey(),
                'paths' => $paths,
            ]);

            return redirect()
                ->route('progress-proyek.index', ['project_id' => $projectId])
                ->with('error', 'Laporan berhasil dihapus, tetapi sebagian file dokumentasi gagal dibersihkan.');
        }

        return redirect()
            ->route('progress-proyek.index', ['project_id' => $projectId])
            ->with('success', 'Laporan progress berhasil dihapus.');
    }

    public function storeDocumentation(Request $request, ProgressProyek $progressProyek)
    {
        Gate::authorize('uploadDocumentation', $progressProyek);
        $this->authorizeProgress($progressProyek);

        $validated = $request->validate([
            'dokumentasi_file' => [
                'required',
                'file',
                'max:51200',
                'mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,csv,dwg,dxf,ifc,skp,zip,rar',
            ],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $file = $validated['dokumentasi_file'];
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => abort(422, 'Tipe file tidak didukung.'),
        };

        $directory = 'progress-dokumentasi/'.$progressProyek->getKey();
        $storedName = Str::uuid().'.'.$extension;
        $path = $file->storeAs($directory, $storedName, 'local');

        if ($path === false) {
            abort(500, 'File dokumentasi gagal disimpan.');
        }

        try {
            $progressProyek->dokumentasi()->create([
                'nama_file_asli' => Str::substr(basename($file->getClientOriginalName()), 0, 255),
                'path_file' => $path,
                'keterangan' => $validated['keterangan'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Dokumentasi berhasil diunggah.');
    }

    public function viewDocumentation(
        ProgressProyek $progressProyek,
        ProgressDokumentasi $dokumentasi
    ) {
        $this->authorizeProgress($progressProyek);
        $this->ensureDocumentationBelongsToProgress($progressProyek, $dokumentasi);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($dokumentasi->path_file), 404);

        return response()->file($disk->path($dokumentasi->path_file));
    }

    public function downloadDocumentation(
        ProgressProyek $progressProyek,
        ProgressDokumentasi $dokumentasi
    ) {
        $this->authorizeProgress($progressProyek);
        $this->ensureDocumentationBelongsToProgress($progressProyek, $dokumentasi);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($dokumentasi->path_file), 404);

        $downloadName = preg_replace(
            '/[^A-Za-z0-9._ -]/',
            '_',
            basename($dokumentasi->nama_file_asli)
        ) ?: 'dokumentasi';

        return $disk->download($dokumentasi->path_file, $downloadName);
    }

    private function ensureDocumentationBelongsToProgress(
        ProgressProyek $progressProyek,
        ProgressDokumentasi $dokumentasi
    ): void {
        abort_unless(
            $dokumentasi->progress_proyek_id === $progressProyek->getKey(),
            404
        );
    }

    private function accessibleProjects()
    {
        $user = Auth::user();
        $role = $user?->role?->name;

        return Proyek::query()
            ->when(
                ! in_array($role, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis'], true),
                fn ($query) => $query->whereIn(
                    'id',
                    ProjectAssignment::query()->where('user_id', $user->id)->select('project_id')
                )
            )
            ->orderBy('nama_proyek')
            ->get();
    }

    private function authorizeProject(int $projectId): void
    {
        abort_unless($this->accessibleProjects()->contains('id', $projectId), 403, 'Anda tidak memiliki akses ke proyek ini.');
    }

    private function authorizeProgress(ProgressProyek $progressProyek): void
    {
        $this->authorizeProject((int) $progressProyek->proyek_id);
    }

    private function ensureUniquePeriod(Proyek $project, CarbonImmutable $date, ?int $exceptId = null): void
    {
        $period = $this->analytics->periodFor($project, $date);
        $exists = ProgressProyek::query()
            ->where('proyek_id', $project->getKey())
            ->whereBetween('tanggal_laporan', [$period['start']->toDateString(), $period['end']->toDateString()])
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->where('id', '<>', $exceptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['tanggal_laporan' => 'Laporan untuk periode minggu proyek tersebut sudah tersedia. Edit laporan yang ada atau pilih periode lain.']);
        }
    }

    private function ensureDateWithinProject(Proyek $project, CarbonImmutable $date): void
    {
        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = $project->tanggal_selesai ? CarbonImmutable::parse($project->tanggal_selesai)->endOfDay() : null;
        if ($date->lessThan($start) || ($end !== null && $date->greaterThan($end))) {
            throw ValidationException::withMessages(['tanggal_laporan' => 'Tanggal laporan harus berada dalam periode proyek.']);
        }
    }

    private function ensureCumulativeProgress(Proyek $project, float $value, ?int $exceptId = null): void
    {
        $latest = $project->progressProyek()
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->where('id', '<>', $exceptId))
            ->latest('tanggal_laporan')
            ->value('persentase_progress');
        if ($latest !== null && $value < (float) $latest) {
            throw ValidationException::withMessages(['persentase_progress' => 'Progress kumulatif tidak boleh menurun. Gunakan koreksi melalui laporan yang sudah ada atau minta validasi administrator.']);
        }
    }

    private function applyWorkflowState(array $data, string $action): array
    {
        if (! Schema::hasColumn('progress_proyek', 'status_validasi')) {
            return $data;
        }

        $data['status_validasi'] = $action === 'submit' ? 'submitted' : 'draft';
        $data['submitted_at'] = $action === 'submit' ? now() : null;

        return $data;
    }
}
