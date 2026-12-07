<?php

namespace App\Http\Controllers;

use App\Models\LaporanPengawasan;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaporanPengawasanController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', LaporanPengawasan::class);

        $filters = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:proyek,id'],
            'jenis_laporan' => ['nullable', 'in:Harian,Mingguan,Bulanan'],
            'status' => ['nullable', 'in:Draft,Diajukan,Disetujui,Perlu Perbaikan'],
            'search' => ['nullable', 'string', 'max:150'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
        ]);
        $reportingAvailable = Schema::hasTable('laporan_pengawasans');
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
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($filters['jenis_laporan'] ?? null, fn (Builder $query, string $type) => $query->where('jenis_laporan', $type))
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $searchQuery) use ($search): void {
                    $term = '%'.$search.'%';
                    $searchQuery->where('jenis_laporan', 'like', $term)
                        ->orWhere('nama_pengawas', 'like', $term)
                        ->orWhere('catatan', 'like', $term)
                        ->orWhere('issues', 'like', $term)
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', $term));
                }))
                ->when($filters['period_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('periode_mulai', '>=', $date))
                ->when($filters['period_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('periode_selesai', '<=', $date))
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

        return view('laporan-pengawasan.index', [
            'reports' => $reports,
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'latestProgress' => $selectedProject?->progressProyek->first(),
            'reportingAvailable' => $reportingAvailable,
            'totalReports' => $summaryQuery?->count() ?? 0,
            'draftReports' => $summaryQuery ? (clone $summaryQuery)->where('status', 'Draft')->count() : 0,
            'submittedReports' => $summaryQuery ? (clone $summaryQuery)->whereIn('status', ['Diajukan', 'Disetujui'])->count() : 0,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless(Schema::hasTable('laporan_pengawasans'), 503, 'Laporan pengawasan belum tersedia karena schema database belum siap.');
        $projects = $this->accessibleProjects();
        $project = $projects->firstWhere('id', $request->integer('proyek_id'));

        abort_unless($project !== null, 404);
        Gate::authorize('create', [LaporanPengawasan::class, $project]);

        return view('laporan-pengawasan.create', compact('project'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('laporan_pengawasans'), 503, 'Laporan pengawasan belum tersedia karena schema database belum siap.');
        $data = $request->validate($this->rules());
        $project = Proyek::findOrFail($data['proyek_id']);
        Gate::authorize('create', [LaporanPengawasan::class, $project]);
        $data['user_id'] = $request->user()->id;
        $data = $this->prepareChecklistData($data);
        $data['photo_references'] = $this->storePhotos($request, []);
        if (($data['status'] ?? 'Draft') === 'Diajukan') {
            $data['submitted_at'] = now();
        }
        $data = $this->filterAvailableColumns($data);
        $report = LaporanPengawasan::create($data);

        return redirect()->route('laporan-pengawasan.show', $report)->with('success', 'Laporan pengawasan berhasil dibuat.');
    }

    public function show(int $laporanPengawasan): View
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('view', $laporanPengawasan);

        return view('laporan-pengawasan.show', ['report' => $laporanPengawasan->load(['proyek', 'user'])]);
    }

    public function edit(int $laporanPengawasan): View
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('update', $laporanPengawasan);

        return view('laporan-pengawasan.edit', ['report' => $laporanPengawasan->load('proyek')]);
    }

    public function update(Request $request, int $laporanPengawasan): RedirectResponse
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('update', $laporanPengawasan);
        $data = $this->prepareChecklistData($request->validate($this->rules(false)));
        $data['photo_references'] = $this->storePhotos($request, $laporanPengawasan->photo_references ?? []);
        if (($data['status'] ?? $laporanPengawasan->status) === 'Diajukan' && $laporanPengawasan->submitted_at === null) {
            $data['submitted_at'] = now();
        }
        $data = $this->filterAvailableColumns($data);
        $laporanPengawasan->update($data);

        return redirect()->route('laporan-pengawasan.show', $laporanPengawasan)->with('success', 'Laporan pengawasan berhasil diperbarui.');
    }

    public function destroy(int $laporanPengawasan): RedirectResponse
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('delete', $laporanPengawasan);
        $projectId = $laporanPengawasan->proyek_id;
        foreach ($laporanPengawasan->photo_references ?? [] as $photo) {
            if (! empty($photo['path'])) {
                Storage::disk('private')->delete($photo['path']);
            }
        }
        $laporanPengawasan->delete();

        return redirect()->route('laporan-pengawasan.index', ['project_id' => $projectId])->with('success', 'Laporan pengawasan berhasil dihapus.');
    }

    private function rules(bool $withProject = true): array
    {
        return [
            'proyek_id' => [$withProject ? 'required' : 'sometimes', 'exists:proyek,id'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'jenis_laporan' => ['required', 'string', 'max:100'],
            'nama_pengawas' => ['nullable', 'string', 'max:150'],
            'rencana_kegiatan' => ['nullable', 'string'],
            'kegiatan_selesai' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'inspection_checklist' => ['nullable', 'array'],
            'status' => ['required', 'in:Draft,Diajukan,Disetujui,Perlu Perbaikan'],
            'physical_progress' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'schedule_progress' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'issues' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'materials_equipment' => ['nullable', 'string'],
            'safety_checklist' => ['nullable', 'array'],
            'quality_checklist' => ['nullable', 'array'],
            'cleanliness_checklist' => ['nullable', 'array'],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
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

    private function prepareChecklistData(array $data): array
    {
        foreach (['inspection_checklist', 'safety_checklist', 'quality_checklist', 'cleanliness_checklist'] as $field) {
            if (isset($data[$field])) {
                if (isset($data[$field]['status']) || isset($data[$field]['note'])) {
                    $data[$field] = [
                        'status' => in_array($data[$field]['status'] ?? 'Tidak diperiksa', ['Sesuai', 'Perlu tindak lanjut', 'Tidak diperiksa'], true)
                            ? ($data[$field]['status'] ?? 'Tidak diperiksa')
                            : 'Tidak diperiksa',
                        'note' => Str::substr((string) ($data[$field]['note'] ?? ''), 0, 2000),
                    ];
                } else {
                    $data[$field] = array_map(fn (mixed $value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN), $data[$field]);
                }
            }
        }

        unset($data['photos']);

        return $data;
    }

    private function filterAvailableColumns(array $data): array
    {
        return array_filter(
            $data,
            fn (mixed $value, string $column): bool => Schema::hasColumn('laporan_pengawasans', $column),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function storePhotos(Request $request, array $existing): array
    {
        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store('laporan-pengawasan', 'private');
            if ($path !== false) {
                $existing[] = ['path' => $path, 'name' => Str::substr($photo->getClientOriginalName(), 0, 255)];
            }
        }

        return array_values($existing);
    }

    public function viewPhoto(int $laporanPengawasan, int $photo)
    {
        $laporanPengawasan = $this->findReport($laporanPengawasan);
        Gate::authorize('view', $laporanPengawasan);
        $reference = $laporanPengawasan->photo_references[$photo] ?? null;
        abort_unless(is_array($reference) && ! empty($reference['path']), 404);
        abort_unless(Storage::disk('private')->exists($reference['path']), 404);

        return response()->file(Storage::disk('private')->path($reference['path']));
    }

    private function findReport(int $reportId): LaporanPengawasan
    {
        abort_unless(Schema::hasTable('laporan_pengawasans'), 503, 'Laporan pengawasan belum tersedia karena schema database belum siap.');

        return LaporanPengawasan::findOrFail($reportId);
    }
}
