<?php

namespace App\Http\Controllers;

use App\Models\ProgressDokumentasi;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Services\ProgressAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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
use Symfony\Component\HttpFoundation\Response;

class ProgressProyekController extends Controller
{
    public function __construct(private readonly ProgressAnalyticsService $analytics) {}

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', ProgressProyek::class);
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
            $progress->setAttribute('weekly_planned', $week['plannedWeekly'] ?? null);
            $progress->setAttribute('weekly_actual', $week['actualWeekly'] ?? (float) $progress->persentase_progress);
            $progress->setAttribute('weekly_cumulative', $week['actual'] ?? (float) $progress->persentase_progress);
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
            'weeklyOverridesAvailable' => $this->analytics->weeklyOverridesAvailable(),
        ]);
    }

    public function weeklyStore(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', ProgressProyek::class);
        abort_unless($this->analytics->weeklyFieldsAvailable(), 503, 'Input mingguan belum tersedia karena migration weekly progress belum diterapkan.');

        $validated = $request->validate([
            'proyek_id' => ['required', 'integer', 'exists:proyek,id'],
            'week_number' => ['required', 'integer', 'min:1'],
            'initialize_week' => ['nullable', 'boolean'],
            'planned_percentage' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'weekly_realization' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'planned_cumulative_override' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'actual_cumulative_override' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'weekly_deviation_override' => ['nullable', 'numeric', 'min:-100', 'max:100', 'decimal:0,2'],
            'cumulative_deviation_override' => ['nullable', 'numeric', 'min:-100', 'max:100', 'decimal:0,2'],
        ]);
        $this->authorizeProject((int) $validated['proyek_id']);
        $project = Proyek::findOrFail($validated['proyek_id']);
        $weekNumber = (int) $validated['week_number'];
        $period = $this->analytics->periodForWeek($project, $weekNumber);
        $weeklyFields = ['planned_percentage', 'weekly_realization', 'planned_cumulative_override', 'actual_cumulative_override', 'weekly_deviation_override', 'cumulative_deviation_override'];
        $weeklyData = $this->filterWeeklyFields(array_intersect_key($validated, array_flip($weeklyFields)));
        if ($weeklyData === [] && ! (bool) ($validated['initialize_week'] ?? false)) {
            throw ValidationException::withMessages(['week_number' => 'Isi setidaknya satu nilai mingguan atau tambahkan periode baru.']);
        }

        DB::transaction(function () use ($project, $period, $weekNumber, $weeklyData): void {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($project->getKey());
            $periodReports = $lockedProject->progressProyek()
                ->where(function (Builder $query) use ($weekNumber, $period): void {
                    $query->where('week_number', $weekNumber)
                        ->orWhereBetween('tanggal_laporan', [$period['start']->toDateString(), $period['end']->toDateString()]);
                })
                ->lockForUpdate()
                ->get();

            if ($periodReports->count() > 1) {
                throw ValidationException::withMessages(['week_number' => 'Periode minggu ini memiliki lebih dari satu laporan. Selesaikan duplikasi data sebelum melanjutkan.']);
            }

            $report = $periodReports->first();
            if ($report !== null && $report->week_number !== null && (int) $report->week_number !== $weekNumber) {
                throw ValidationException::withMessages(['week_number' => 'Tanggal laporan yang sudah tersimpan terhubung ke nomor minggu yang berbeda.']);
            }

            if ($report === null) {
                $this->assertWeeklyTotals($lockedProject, $weeklyData);
                $reportData = [
                    'proyek_id' => $lockedProject->getKey(),
                    'user_id' => Auth::id(),
                    'week_number' => $weekNumber,
                    'tanggal_laporan' => $period['end']->toDateString(),
                    'persentase_progress' => 0,
                    'uraian_pekerjaan' => 'Laporan progress minggu M-'.$weekNumber,
                ];
                if (Schema::hasColumn('progress_proyek', 'status_validasi')) {
                    $reportData['status_validasi'] = 'draft';
                }
                ProgressProyek::create($reportData + $weeklyData);
            } else {
                $this->assertWeeklyTotals($lockedProject, $weeklyData, $report);
                $report->fill($weeklyData + [
                    'week_number' => $weekNumber,
                    'user_id' => Auth::id(),
                ]);
                $report->save();
            }

            $this->recalculateWeeklyCumulative($lockedProject);
        });

        $message = 'Data minggu M-'.$weekNumber.' berhasil disimpan.';
        if ($request->expectsJson()) {
            return response()->json($this->weeklyPayload($project, $message));
        }

        return back()->with('success', $message);
    }

    public function weeklyUpdate(Request $request, ProgressProyek $progressProyek): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $progressProyek);
        abort_unless($this->analytics->weeklyFieldsAvailable(), 503, 'Input mingguan belum tersedia karena migration weekly progress belum diterapkan.');
        $this->authorizeProgress($progressProyek);

        $validated = $request->validate([
            'planned_percentage' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'weekly_realization' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'planned_cumulative_override' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'actual_cumulative_override' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'weekly_deviation_override' => ['sometimes', 'nullable', 'numeric', 'min:-100', 'max:100', 'decimal:0,2'],
            'cumulative_deviation_override' => ['sometimes', 'nullable', 'numeric', 'min:-100', 'max:100', 'decimal:0,2'],
        ]);
        if ($validated === []) {
            throw ValidationException::withMessages(['week_number' => 'Tidak ada nilai mingguan yang dikirim untuk disimpan.']);
        }
        $validated = $this->filterWeeklyFields($validated);

        DB::transaction(function () use ($validated, $progressProyek): void {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($progressProyek->proyek_id);
            $this->assertWeeklyTotals($lockedProject, $validated, $progressProyek);
            $progressProyek->fill($validated);
            $progressProyek->user_id = Auth::id();
            $progressProyek->save();
            $this->recalculateWeeklyCumulative($lockedProject);
        });

        $message = 'Input progres minggu berhasil diperbarui.';
        if ($request->expectsJson()) {
            return response()->json($this->weeklyPayload($progressProyek->proyek()->firstOrFail(), $message));
        }

        return back()->with('success', $message);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', ProgressProyek::class);
        if (! $request->filled('project_id')) {
            return redirect()->route('project-selection.index', 'progress-perencanaan');
        }
        $project = $this->accessibleProjects()->firstWhere('id', $request->integer('project_id'));
        abort_unless($project !== null, 403, 'Anda tidak memiliki akses ke proyek ini.');
        $curve = $this->analytics->forProject($project);

        return view('progress-proyek.create', [
            'proyeks' => collect([$project]),
            'project' => $project,
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
            'suggestedWeek' => max(1, $request->integer('week_number', 1)),
            'hasWorkItems' => $curve['hasWorkItems'],
            'derivedProgress' => $curve['actualProgress'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ProgressProyek::class);

        $projectForRules = is_numeric($request->input('proyek_id'))
            ? Proyek::query()->find($request->integer('proyek_id'))
            : null;
        $hasWorkItems = $projectForRules !== null && $this->analytics->hasWorkItems($projectForRules);
        $driveUrlAvailable = Schema::hasColumn('progress_proyek', 'drive_url');
        $rules = [
            'proyek_id' => 'required|exists:proyek,id',
            'tanggal_laporan' => 'required|date',
            'persentase_progress' => $hasWorkItems || $request->filled('realisasi_mingguan') ? ['nullable', 'numeric', 'min:0', 'max:100'] : ['required', 'numeric', 'min:0', 'max:100'],
            'week_number' => $hasWorkItems ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'rencana_mingguan' => $hasWorkItems ? ['prohibited'] : ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'realisasi_mingguan' => $hasWorkItems ? ['prohibited'] : ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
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
        if ($hasWorkItems) {
            $validated['persentase_progress'] = number_format($this->analytics->forProject($project)['actualProgress'], 2, '.', '');
            unset($validated['week_number'], $validated['rencana_mingguan'], $validated['realisasi_mingguan']);
        } else {
            $validated = $this->applyWeeklyInput($validated, $project);
        }
        $validated = $this->applyWorkflowState($validated, $action);
        $progress = DB::transaction(function () use ($validated, $project, $reportDate, $hasWorkItems): ProgressProyek {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($project->getKey());
            $this->ensureUniquePeriod($lockedProject, $reportDate);
            if (! $hasWorkItems && isset($validated['week_number'])) {
                $this->ensureUniqueWeek($lockedProject, (int) $validated['week_number']);
            }
            if (! $hasWorkItems) {
                $this->assertWeeklyTotals($lockedProject, $validated);
                $this->ensureCumulativeProgress($lockedProject, (float) $validated['persentase_progress']);
            }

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

    public function exportPdf(Request $request, Proyek $proyek): Response
    {
        Gate::authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan']);

        return Pdf::loadView('progress-proyek.pdf', [
            'proyek' => $proyek,
            'sCurve' => $this->analytics->forProject($proyek),
        ])->setPaper('a4', 'landscape')
            ->download('kurva-s-'.Str::slug($proyek->kode_proyek ?? $proyek->id).'-'.now()->format('Ymd-His').'.pdf');
    }

    public function edit(ProgressProyek $progressProyek): View
    {
        Gate::authorize('update', $progressProyek);
        $this->authorizeProgress($progressProyek);
        $curve = $this->analytics->forProject($progressProyek->proyek);

        return view('progress-proyek.edit', [
            'progress' => $progressProyek->load(['user', 'proyek']),
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
            'workflowAvailable' => Schema::hasColumn('progress_proyek', 'status_validasi'),
            'hasWorkItems' => $curve['hasWorkItems'],
            'derivedProgress' => $curve['actualProgress'],
        ]);
    }

    public function update(Request $request, ProgressProyek $progressProyek): RedirectResponse
    {
        Gate::authorize('update', $progressProyek);

        $project = $progressProyek->proyek;
        $hasWorkItems = $this->analytics->hasWorkItems($project);
        $driveUrlAvailable = Schema::hasColumn('progress_proyek', 'drive_url');
        $rules = [
            'tanggal_laporan' => ['required', 'date'],
            'persentase_progress' => $hasWorkItems || $request->filled('realisasi_mingguan') ? ['nullable', 'numeric', 'min:0', 'max:100'] : ['required', 'numeric', 'min:0', 'max:100'],
            'week_number' => $hasWorkItems ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'rencana_mingguan' => $hasWorkItems ? ['prohibited'] : ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'realisasi_mingguan' => $hasWorkItems ? ['prohibited'] : ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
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
        $reportDate = CarbonImmutable::parse($validated['tanggal_laporan']);
        $this->ensureDateWithinProject($project, $reportDate);
        $action = $validated['action'] ?? 'draft';
        unset($validated['action']);
        unset($validated['drive_url']);
        if ($driveUrlAvailable) {
            $validated['drive_url'] = $request->input('drive_url');
        }
        if ($hasWorkItems) {
            $validated['persentase_progress'] = number_format($this->analytics->forProject($project)['actualProgress'], 2, '.', '');
            unset($validated['week_number'], $validated['rencana_mingguan'], $validated['realisasi_mingguan']);
        } else {
            $validated = $this->applyWeeklyInput($validated, $project, $progressProyek->getKey(), $progressProyek);
        }
        $workflowData = $this->applyWorkflowState($validated, $action);
        DB::transaction(function () use ($progressProyek, $project, $reportDate, $workflowData, $hasWorkItems): void {
            $lockedProject = Proyek::query()->lockForUpdate()->findOrFail($project->getKey());
            $this->ensureUniquePeriod($lockedProject, $reportDate, $progressProyek->getKey());
            if (! $hasWorkItems && isset($workflowData['week_number'])) {
                $this->ensureUniqueWeek($lockedProject, (int) $workflowData['week_number'], $progressProyek->getKey());
            }
            if (! $hasWorkItems) {
                $this->assertWeeklyTotals($lockedProject, $workflowData, $progressProyek);
                $this->ensureCumulativeProgress($lockedProject, (float) $workflowData['persentase_progress'], $progressProyek->getKey());
            }
            $progressProyek->fill($workflowData);
            $progressProyek->user_id = Auth::id();
            $progressProyek->save();
            if (! $hasWorkItems && $this->analytics->weeklyFieldsAvailable()) {
                $this->recalculateWeeklyCumulative($lockedProject);
            }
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
                ! in_array($role, ['Admin', 'Direktur', 'Manager', 'Staff Teknik', 'Staff Administrasi', 'Staf Teknis'], true),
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
        Gate::authorize('view', $progressProyek);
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

    private function ensureUniqueWeek(Proyek $project, int $weekNumber, ?int $exceptId = null): void
    {
        $exists = ProgressProyek::query()
            ->where('proyek_id', $project->getKey())
            ->where('week_number', $weekNumber)
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->where('id', '<>', $exceptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['week_number' => 'Periode minggu tersebut sudah memiliki laporan progress.']);
        }
    }

    /** @param array<string, mixed> $weeklyData */
    private function assertWeeklyTotals(Proyek $project, array $weeklyData, ?ProgressProyek $existingReport = null): void
    {
        $errors = [];
        foreach ([
            'planned_percentage' => 'Rencana mingguan kumulatif tidak boleh melebihi 100%.',
            'weekly_realization' => 'Realisasi mingguan kumulatif tidak boleh melebihi 100%.',
        ] as $field => $message) {
            if (! array_key_exists($field, $weeklyData)) {
                continue;
            }

            $currentTotal = (float) $project->progressProyek()->sum($field);
            $oldValue = (float) ($existingReport?->{$field} ?? 0);
            $newValue = (float) ($weeklyData[$field] ?? 0);
            if (round($currentTotal - $oldValue + $newValue, 2) > 100) {
                $errors[$field] = $message;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<string, mixed> $validated */
    private function applyWeeklyInput(array $validated, Proyek $project, ?int $exceptId = null, ?ProgressProyek $currentReport = null): array
    {
        $hasPlanInput = array_key_exists('rencana_mingguan', $validated);
        $hasActualInput = array_key_exists('realisasi_mingguan', $validated);
        if (! $this->analytics->weeklyFieldsAvailable() || (! $hasPlanInput && ! $hasActualInput)) {
            unset($validated['week_number'], $validated['rencana_mingguan'], $validated['realisasi_mingguan']);

            return $validated;
        }

        $curve = $this->analytics->forProject($project);
        $weekNumber = (int) ($validated['week_number'] ?? $this->analytics->periodFor($project, CarbonImmutable::parse($validated['tanggal_laporan']))['number']);
        $oldReports = $project->progressProyek()
            ->where('week_number', $weekNumber)
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->where('id', $exceptId))
            ->get();
        if ($oldReports->count() > 1) {
            throw ValidationException::withMessages(['week_number' => 'Periode minggu tersebut memiliki lebih dari satu laporan.']);
        }

        $oldReport = $currentReport !== null && (int) $currentReport->week_number === $weekNumber
            ? $currentReport
            : $oldReports->first();
        $previousCumulative = (float) ($curve['actualCumulative'][$weekNumber - 2] ?? 0);
        $weeklyRealization = $hasActualInput
            ? (float) ($validated['realisasi_mingguan'] ?? 0)
            : (float) ($oldReport?->weekly_realization ?? 0);
        $weeklyPlan = $hasPlanInput
            ? ($validated['rencana_mingguan'] === null ? null : (float) $validated['rencana_mingguan'])
            : $oldReport?->planned_percentage;
        $cumulative = (float) ($oldReport?->actual_cumulative_override ?? min(100.0, $previousCumulative + $weeklyRealization));

        $validated['week_number'] = $weekNumber;
        if ($hasPlanInput) {
            $validated['planned_percentage'] = $weeklyPlan;
        }
        if ($hasActualInput) {
            $validated['weekly_realization'] = $weeklyRealization;
        }
        $validated['persentase_progress'] = number_format($cumulative, 2, '.', '');
        unset($validated['rencana_mingguan'], $validated['realisasi_mingguan']);

        return $validated;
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

    private function recalculateWeeklyCumulative(Proyek $project): void
    {
        $curve = $this->analytics->forProject($project->fresh());
        $rows = $project->progressProyek()->whereNotNull('week_number')->get()->keyBy('week_number');
        foreach ($rows as $week => $row) {
            $calculated = $curve['actualCumulative'][(int) $week - 1] ?? (float) $row->persentase_progress;
            if ((float) $row->persentase_progress !== (float) $calculated) {
                $row->persentase_progress = number_format((float) $calculated, 2, '.', '');
                $row->saveQuietly();
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function filterWeeklyFields(array $data): array
    {
        return array_filter(
            $data,
            fn (mixed $value, string $field): bool => Schema::hasColumn('progress_proyek', $field),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** @return array<string, mixed> */
    private function weeklyPayload(Proyek $project, string $message): array
    {
        $curve = $this->analytics->forProject($project->fresh());

        return [
            'message' => $message,
            'curve' => [
                'labels' => $curve['labels'],
                'hasWorkItems' => $curve['hasWorkItems'],
                'plannedProgress' => $curve['plannedProgress'],
                'actualProgress' => $curve['actualProgress'],
                'deviation' => $curve['deviation'],
                'plannedWeekly' => $curve['plannedWeekly'],
                'actualWeekly' => $curve['actualWeekly'],
                'plannedCumulative' => $curve['plannedCumulative'],
                'actualCumulative' => $curve['actualCumulative'],
                'plannedOverrides' => $curve['plannedOverrides'],
                'actualOverrides' => $curve['actualOverrides'],
                'weeklyDeviationOverrides' => $curve['weeklyDeviationOverrides'],
                'cumulativeDeviationOverrides' => $curve['cumulativeDeviationOverrides'],
                'weeklyRows' => collect($curve['weeklyRows'])->map(fn (array $week): array => [
                    'number' => $week['number'],
                    'plannedWeekly' => $week['plannedWeekly'],
                    'planned' => $week['planned'],
                    'actualWeekly' => $week['actualWeekly'],
                    'actual' => $week['actual'],
                    'weeklyDeviation' => $week['weeklyDeviation'],
                    'deviation' => $week['deviation'],
                    'plannedPercentageRaw' => $week['report']?->planned_percentage,
                    'weeklyRealizationRaw' => $week['report']?->weekly_realization,
                    'plannedCumulativeOverride' => $week['report']?->planned_cumulative_override,
                    'actualCumulativeOverride' => $week['report']?->actual_cumulative_override,
                    'weeklyDeviationOverride' => $week['report']?->weekly_deviation_override,
                    'cumulativeDeviationOverride' => $week['report']?->cumulative_deviation_override,
                    'reportId' => $week['report']?->getKey(),
                    'updateUrl' => $week['report'] ? route('progress-proyek.weekly.update', $week['report']) : null,
                ])->values()->all(),
            ],
        ];
    }
}
