<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LaporanPengawasan;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Services\ProgressAnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class LaporanPengawasanController extends Controller
{
    public function __construct(private readonly ProgressAnalyticsService $progressAnalytics) {}

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', LaporanPengawasan::class);

        $filters = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:proyek,id'],
            'nama_laporan' => ['nullable', 'string', 'max:150'],
            'laporan_ke' => ['nullable', 'string', 'max:50'],
        ]);
        $reportingAvailable = Schema::hasTable('laporan_pengawasans')
            && Schema::hasColumn('laporan_pengawasans', 'nama_laporan')
            && Schema::hasColumn('laporan_pengawasans', 'laporan_ke');
        $projects = $this->accessibleProjects();
        $selectedProject = isset($filters['project_id'])
            ? $projects->firstWhere('id', (int) $filters['project_id'])
            : null;
        if (isset($filters['project_id'])) {
            abort_unless($selectedProject !== null, 403, 'Anda tidak memiliki akses ke proyek ini.');
            Gate::authorize('view', $selectedProject);
            $selectedProject->load([
                'progressProyek' => fn ($query) => $query->latest('tanggal_laporan')->limit(1),
            ]);
        }

        $reports = $reportingAvailable && $selectedProject !== null
            ? LaporanPengawasan::query()
                ->with(['proyek', 'user'])
                ->whereBelongsTo($selectedProject, 'proyek')
                ->when($filters['nama_laporan'] ?? null, fn (Builder $query, string $name) => $query->where('nama_laporan', 'like', '%'.$name.'%'))
                ->when($filters['laporan_ke'] ?? null, fn (Builder $query, string $number) => $query->where('laporan_ke', 'like', '%'.$number.'%'))
                ->latest('periode_mulai')
                ->paginate(12)
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 12, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

        $summaryQuery = $reportingAvailable && $selectedProject !== null
            ? LaporanPengawasan::query()->where('proyek_id', $selectedProject->getKey())
            : null;
        $curve = $selectedProject ? $this->progressAnalytics->forProject($selectedProject) : null;

        return view('laporan-pengawasan.index', [
            'reports' => $reports,
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'latestProgress' => $selectedProject?->progressProyek->first(),
            'curveProgress' => $curve !== null && $curve['totalWeeks'] > 0 ? $curve['actualProgress'] : null,
            'reportingAvailable' => $reportingAvailable,
            'totalReports' => $summaryQuery?->count() ?? 0,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureSchemaAvailable();
        $projects = $this->accessibleProjects();
        $project = $projects->firstWhere('id', $request->integer('proyek_id'));

        abort_unless($project !== null, 404);
        Gate::authorize('create', [LaporanPengawasan::class, $project]);
        $curve = $this->progressAnalytics->forProject($project);

        return view('laporan-pengawasan.create', [
            'project' => $project,
            'nextReportNumbers' => collect(['Harian', 'Mingguan', 'Bulanan'])
                ->mapWithKeys(fn (string $type): array => [$type => $this->nextReportNumber($project, $type)])
                ->all(),
            'curveProgress' => $curve['actualProgress'],
            'plannedProgress' => $curve['plannedProgress'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSchemaAvailable();
        $data = $request->validate($this->rules());
        $project = Proyek::findOrFail($data['proyek_id']);
        Gate::authorize('create', [LaporanPengawasan::class, $project]);
        $photos = $request->file('photos', []);
        $storedPaths = [];

        try {
            $report = DB::transaction(function () use ($data, $photos, $request, $project, &$storedPaths): LaporanPengawasan {
                $lockedProject = Proyek::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();
                Gate::authorize('create', [LaporanPengawasan::class, $lockedProject]);
                $reportNumber = filled($data['laporan_ke'] ?? null)
                    ? $data['laporan_ke']
                    : $data['jenis_laporan'].' Ke-'.$this->nextReportNumber($lockedProject, $data['jenis_laporan']);
                $this->ensureUniqueReportNumber($lockedProject, $data['jenis_laporan'], $reportNumber);
                $curve = $this->progressAnalytics->forProject($lockedProject);
                $reportData = collect($data)->except('photos')->all();
                $reportData['laporan_ke'] = $reportNumber;
                $reportData['user_id'] = $request->user()->getKey();
                $reportData['status'] = 'Diajukan';
                $reportData['submitted_at'] = now();
                $reportData['physical_progress'] = $curve['actualProgress'];
                $reportData['schedule_progress'] = $curve['plannedProgress'];
                $reportData['photo_references'] = $this->storePhotos($photos, [], $storedPaths);
                $report = LaporanPengawasan::create($reportData);

                ActivityLog::record(
                    'Create Laporan Pengawasan',
                    'Laporan pengawasan dibuat dan langsung tercatat.',
                    $report,
                    properties: [
                        'project_id' => $lockedProject->getKey(),
                        'laporan_ke' => $report->laporan_ke,
                        'photo_count' => count($report->photo_references ?? []),
                        'after' => $report->only(['nama_laporan', 'laporan_ke', 'jenis_laporan', 'periode_mulai', 'periode_selesai', 'status']),
                    ]
                );

                return $report;
            });
        } catch (Throwable $exception) {
            $this->cleanupPhotos($storedPaths);
            throw $exception;
        }

        return redirect()->route('laporan-pengawasan.show', $report)->with('success', 'Laporan pengawasan berhasil dibuat.');
    }

    public function show(int $laporanPengawasan): View
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('view', $laporanPengawasan);

        return view('laporan-pengawasan.show', [
            'report' => $laporanPengawasan->load(['proyek.klien', 'user', 'activityLogs.user']),
        ]);
    }

    public function edit(int $laporanPengawasan): View
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('update', $laporanPengawasan);
        $project = $laporanPengawasan->proyek()->firstOrFail();

        return view('laporan-pengawasan.edit', [
            'report' => $laporanPengawasan->load('proyek'),
            'nextReportNumbers' => collect(['Harian', 'Mingguan', 'Bulanan'])
                ->mapWithKeys(fn (string $type): array => [$type => $this->nextReportNumber($project, $type)])
                ->all(),
        ]);
    }

    public function update(Request $request, int $laporanPengawasan): RedirectResponse
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('update', $laporanPengawasan);
        $data = $request->validate($this->rules(false));
        $photos = $request->file('photos', []);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($data, $photos, $laporanPengawasan, &$storedPaths): void {
                $lockedReport = LaporanPengawasan::query()
                    ->whereKey($laporanPengawasan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                Gate::authorize('update', $lockedReport);
                $lockedProject = Proyek::query()->whereKey($lockedReport->proyek_id)->lockForUpdate()->firstOrFail();
                if (count($lockedReport->photo_references ?? []) + count($photos) > 20) {
                    throw ValidationException::withMessages([
                        'photos' => 'Jumlah foto pada satu laporan tidak boleh lebih dari 20.',
                    ]);
                }
                $before = $lockedReport->only([
                    'nama_laporan',
                    'laporan_ke',
                    'jenis_laporan',
                    'periode_mulai',
                    'periode_selesai',
                    'status',
                    'photo_references',
                ]);
                $type = $data['jenis_laporan'];
                $reportNumber = filled($data['laporan_ke'] ?? null)
                    ? $data['laporan_ke']
                    : ($type === $lockedReport->jenis_laporan
                        ? $lockedReport->laporan_ke
                        : $type.' Ke-'.$this->nextReportNumber($lockedProject, $type));
                $this->ensureUniqueReportNumber($lockedProject, $type, $reportNumber, $lockedReport->getKey());
                $reportData = collect($data)->except('photos')->all();
                $reportData['laporan_ke'] = $reportNumber;
                $reportData['photo_references'] = $this->storePhotos(
                    $photos,
                    $lockedReport->photo_references ?? [],
                    $storedPaths,
                );
                $lockedReport->update($reportData);
                ActivityLog::record(
                    'Update Laporan Pengawasan',
                    'Laporan pengawasan diperbarui.',
                    $lockedReport,
                    properties: [
                        'project_id' => $lockedProject->getKey(),
                        'before' => $before,
                        'after' => $lockedReport->fresh()->only([
                            'nama_laporan',
                            'laporan_ke',
                            'jenis_laporan',
                            'periode_mulai',
                            'periode_selesai',
                            'status',
                            'photo_references',
                        ]),
                        'photos_added' => count($photos),
                    ]
                );
            });
        } catch (Throwable $exception) {
            $this->cleanupPhotos($storedPaths);
            throw $exception;
        }

        return redirect()->route('laporan-pengawasan.show', $laporanPengawasan)->with('success', 'Laporan pengawasan berhasil diperbarui.');
    }

    public function destroy(int $laporanPengawasan): RedirectResponse
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('delete', $laporanPengawasan);
        $projectId = $laporanPengawasan->proyek_id;
        $paths = collect($laporanPengawasan->photo_references ?? [])
            ->pluck('path')
            ->filter(fn (mixed $path): bool => is_string($path) && str_starts_with($path, 'laporan-pengawasan/'))
            ->all();
        $laporanPengawasan->delete();
        if ($paths !== [] && ! Storage::disk('private')->delete($paths)) {
            Log::error('File foto laporan tidak berhasil dihapus setelah metadata dihapus.', [
                'report_id' => $laporanPengawasan->getKey(),
                'paths' => $paths,
            ]);

            return redirect()->route('laporan-pengawasan.index', ['project_id' => $projectId])
                ->with('error', 'Laporan terhapus, tetapi sebagian foto gagal dibersihkan.');
        }

        return redirect()->route('laporan-pengawasan.index', ['project_id' => $projectId])->with('success', 'Laporan pengawasan berhasil dihapus.');
    }

    private function rules(bool $withProject = true): array
    {
        $rules = [
            'nama_laporan' => ['required', 'string', 'max:150'],
            'laporan_ke' => ['nullable', 'string', 'max:50'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'jenis_laporan' => ['required', 'in:Harian,Mingguan,Bulanan'],
            'rencana_kegiatan' => ['nullable', 'string'],
            'kegiatan_selesai' => ['nullable', 'string'],
            'issues' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($withProject) {
            $rules['proyek_id'] = ['required', 'exists:proyek,id'];
        }

        return $rules;
    }

    private function accessibleProjects(): Collection
    {
        $user = Auth::user();

        return Proyek::query()
            ->with(['klien'])
            ->withMax('progressProyek', 'persentase_progress')
            ->when(! in_array($user->role?->name, ['Admin', 'Direktur', 'Manager'], true), fn (Builder $query) => $query->whereIn('id', ProjectAssignment::query()->where('user_id', $user->id)->select('project_id')))
            ->orderBy('nama_proyek')
            ->get();
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, string>  $storedPaths
     * @return array<int, array{name: string, path: string}>
     */
    private function storePhotos(array $photos, array $existing, array &$storedPaths): array
    {
        foreach ($photos as $photo) {
            $path = $photo->store('laporan-pengawasan', 'private');
            if ($path === false) {
                throw new \RuntimeException('Foto laporan gagal disimpan ke private storage.');
            }
            $storedPaths[] = $path;
            $existing[] = ['path' => $path, 'name' => Str::substr($photo->getClientOriginalName(), 0, 255)];
        }

        return array_values($existing);
    }

    /** @param array<int, string> $paths */
    private function cleanupPhotos(array $paths): void
    {
        if ($paths !== [] && ! Storage::disk('private')->delete($paths)) {
            Log::error('Foto laporan gagal dibersihkan setelah transaksi dibatalkan.', ['paths' => $paths]);
        }
    }

    public function viewPhoto(int $laporanPengawasan, int $photo)
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('view', $laporanPengawasan);
        $reference = $laporanPengawasan->photo_references[$photo] ?? null;
        abort_unless(
            is_array($reference)
                && is_string($reference['path'] ?? null)
                && str_starts_with($reference['path'], 'laporan-pengawasan/')
                && ! str_contains($reference['path'], '..'),
            404
        );
        abort_unless(Storage::disk('private')->exists($reference['path']), 404);

        return response()->file(Storage::disk('private')->path($reference['path']));
    }

    private function findReport(int $reportId): LaporanPengawasan
    {
        $this->ensureSchemaAvailable();

        return LaporanPengawasan::findOrFail($reportId);
    }

    private function ensureSchemaAvailable(): void
    {
        abort_unless(
            Schema::hasTable('laporan_pengawasans')
                && Schema::hasColumn('laporan_pengawasans', 'nama_laporan')
                && Schema::hasColumn('laporan_pengawasans', 'laporan_ke'),
            503,
            'Fitur penomoran laporan belum aktif. Terapkan migration workflow laporan terlebih dahulu.'
        );
    }

    private function nextReportNumber(Proyek $project, string $type): int
    {
        $latestSequence = LaporanPengawasan::query()
            ->where('proyek_id', $project->getKey())
            ->where('jenis_laporan', $type)
            ->whereNotNull('laporan_ke')
            ->pluck('laporan_ke')
            ->reduce(function (int $current, string $label) use ($type): int {
                if (preg_match('/^'.preg_quote($type, '/').' Ke-(\d+)$/D', $label, $matches) !== 1) {
                    return $current;
                }

                return max($current, (int) $matches[1]);
            }, 0);

        return $latestSequence + 1;
    }

    private function ensureUniqueReportNumber(Proyek $project, string $type, string $number, ?int $exceptId = null): void
    {
        $exists = LaporanPengawasan::query()
            ->where('proyek_id', $project->getKey())
            ->where('jenis_laporan', $type)
            ->where('laporan_ke', $number)
            ->when($exceptId !== null, fn (Builder $query): Builder => $query->where('id', '<>', $exceptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'laporan_ke' => 'Nomor laporan sudah digunakan untuk jenis laporan dan proyek ini.',
            ]);
        }
    }
}
