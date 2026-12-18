<?php

namespace App\Http\Controllers;

use App\Enums\DokumenVerificationStatus;
use App\Models\ActivityLog;
use App\Models\DokumenProyek;
use App\Models\KategoriDokumen;
use App\Models\Klien;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\User;
use App\Models\VersiDokumen;
use App\Services\DokumenFileService;
use App\Services\DokumenVersionUploadService;
use App\Support\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DokumenProyekController extends Controller
{
    public function __construct(
        private readonly DokumenFileService $fileService,
        private readonly DokumenVersionUploadService $versionUploadService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'proyek_id' => ['nullable', 'integer', 'exists:proyek,id'],
            'client_id' => ['nullable', 'integer', 'exists:klien,id'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'format' => ['nullable', 'in:all,pdf,office,cad,image,archive'],
        ]);
        $proyeks = $this->visibleProjects($user);
        $selectedProject = isset($filters['proyek_id'])
            ? $proyeks->firstWhere('id', (int) $filters['proyek_id'])
            : $proyeks->first();
        if ($selectedProject === null) {
            if (isset($filters['proyek_id'])) {
                abort(403, 'Anda tidak memiliki akses ke proyek ini.');
            }

            return redirect()->route('project-selection.index', 'dokumen');
        }
        $filters['proyek_id'] = $selectedProject->getKey();

        $formatExtensions = [
            'pdf' => ['pdf'],
            'office' => ['doc', 'docx', 'xls', 'xlsx'],
            'cad' => ['dwg', 'dxf', 'dgn', 'cad', 'skp', 'ifc'],
            'image' => ['jpg', 'jpeg', 'png', 'webp'],
            'archive' => ['zip', 'rar'],
        ];

        Gate::authorize('view', $selectedProject);
        $visibleDocuments = $this->visibleDocuments($user)->where('proyek_id', $selectedProject->id);
        $query = (clone $visibleDocuments)
            ->with(['proyek.klien', 'kategoriDokumen', 'versiTerbaru.pengunggah'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query->where('nama_dokumen', 'like', '%'.$search.'%')->orWhere('nomor_dokumen', 'like', '%'.$search.'%')))
            ->when($filters['proyek_id'] ?? null, fn (Builder $query, int $projectId) => $query->where('proyek_id', $projectId))
            ->when($filters['client_id'] ?? null, fn (Builder $query, int $clientId) => $query->whereHas('proyek', fn (Builder $projectQuery) => $projectQuery->where('klien_id', $clientId)))
            ->when($filters['year'] ?? null, fn (Builder $query, int $year) => $query->whereYear('dokumen_proyek.created_at', $year))
            ->when(($filters['format'] ?? 'all') !== 'all' && isset($formatExtensions[$filters['format'] ?? '']), fn (Builder $query) => $query->whereHas('versiDokumen', fn (Builder $versionQuery) => $versionQuery->whereIn('ekstensi', $formatExtensions[$filters['format']])))
            ->latest();

        return view('dokumen-proyek.index', [
            'dokumenProyek' => $query->paginate(12)->withQueryString(),
            'proyeks' => $proyeks,
            'selectedProject' => $selectedProject,
            'klien' => Klien::query()
                ->whereIn('id', $this->visibleProjectQuery($user)->select('klien_id'))
                ->orderBy('nama_klien')
                ->get(),
            'progressProyek' => $this->visibleProgress($user),
            'kategoriDokumen' => KategoriDokumen::query()->orderBy('nama_kategori')->get(),
            'filters' => $filters,
            'statuses' => DokumenVerificationStatus::cases(),
            'templateAvailable' => Schema::hasColumn('kategori_dokumen', 'template_path'),
            'canManageCategories' => Gate::forUser($user)->allows('viewAny', KategoriDokumen::class),
            'users' => User::query()
                ->whereIn('id', VersiDokumen::query()
                    ->whereIn('dokumen_proyek_id', (clone $visibleDocuments)->select('id'))
                    ->select('user_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'dmsSummary' => [
                'documents' => (clone $visibleDocuments)->count(),
                'categories' => $this->visibleCategories($selectedProject->getKey()),
                'versions' => VersiDokumen::query()
                    ->whereHas('dokumenProyek', fn (Builder $documentQuery) => $documentQuery->where('proyek_id', $selectedProject->getKey()))
                    ->count(),
            ],
            'recentDocuments' => (clone $visibleDocuments)
                ->with(['proyek.klien', 'versiTerbaru.pengunggah'])
                ->latest()
                ->limit(5)
                ->get(),
            'recentActivities' => VersiDokumen::query()
                ->whereHas('dokumenProyek', fn (Builder $documentQuery) => $documentQuery->where('proyek_id', $selectedProject->getKey()))
                ->with(['dokumenProyek.proyek', 'pengunggah'])
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('dokumen-proyek.create', [
            'proyeks' => $this->visibleProjects(request()->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'proyek_id' => ['required', 'exists:proyek,id'],
            'nomor_dokumen' => ['nullable', 'string', 'max:100', 'unique:dokumen_proyek,nomor_dokumen'],
            'nama_dokumen' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'drive_url' => ['nullable', 'url', 'max:2048'],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'max:256000'],
        ]);

        $project = Proyek::findOrFail($validated['proyek_id']);
        Gate::authorize('create', [DokumenProyek::class, $project]);

        $document = DB::transaction(function () use ($validated, $project, $request): DokumenProyek {
            $lockedProject = Proyek::query()->whereKey($project->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('create', [DokumenProyek::class, $lockedProject]);

            $documentData = collect($validated)->only([
                'proyek_id',
                'nomor_dokumen',
                'nama_dokumen',
                'deskripsi',
                'drive_url',
            ])->all();
            if (empty($documentData['nomor_dokumen'])) {
                $documentData['nomor_dokumen'] = 'DOC-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
            }
            $document = DokumenProyek::create($documentData);

            ActivityLog::record(
                'document_created',
                'Dokumen proyek dibuat.',
                $document,
                properties: [
                    'project_id' => $lockedProject->getKey(),
                    'category_id' => $document->kategori_dokumen_id,
                    'after' => $document->only(['nomor_dokumen', 'nama_dokumen', 'proyek_id', 'kategori_dokumen_id', 'status_verifikasi']),
                ]
            );

            $this->versionUploadService->upload($request, $document, $request->file('files', []));

            return $document;
        });

        return redirect()->route('dokumen-proyek.show', $document)->with('success', 'Dokumen proyek berhasil dibuat.');
    }

    public function show(DokumenProyek $dokumenProyek): View
    {
        Gate::authorize('view', $dokumenProyek);
        $dokumenProyek->load([
            'proyek.klien',
            'kategoriDokumen',
            'progressProyek',
            'versiTerbaru',
            'versiDokumen.pengunggah',
            'activityLogs.user',
        ]);

        return view('dokumen-proyek.show', [
            'dokumenProyek' => $dokumenProyek,
            'hasCurrentReviewPass' => ActivityLog::hasPropertiesColumn() && ActivityLog::query()
                ->where('subject_type', class_basename(DokumenProyek::class))
                ->where('subject_id', $dokumenProyek->getKey())
                ->where('activity', 'document_review_pass')
                ->where('properties->verification_cycle', $dokumenProyek->verification_cycle)
                ->exists(),
            'workflowRecipients' => User::query()->with('role')->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik']))->where('status', 'active')->orderBy('name')->get(),
            'workflowSubmissions' => Schema::hasTable('document_workflow_submissions') ? $dokumenProyek->workflowSubmissions()->with(['submitter', 'recipient', 'version'])->get() : collect(),
        ]);
    }

    public function edit(DokumenProyek $dokumenProyek): View
    {
        Gate::authorize('update', $dokumenProyek);

        return view('dokumen-proyek.edit', [
            'dokumenProyek' => $dokumenProyek,
            'proyeks' => $this->visibleProjects(request()->user()),
            'progressProyek' => $this->visibleProgress(request()->user()),
            'kategoriDokumen' => KategoriDokumen::query()->where(fn (Builder $query) => $query->active()->orWhereKey($dokumenProyek->kategori_dokumen_id))
                ->orderBy('nama_kategori')
                ->get(),
        ]);
    }

    public function update(Request $request, DokumenProyek $dokumenProyek): RedirectResponse
    {
        Gate::authorize('update', $dokumenProyek);

        $validated = $request->validate([
            'proyek_id' => ['required', 'exists:proyek,id'],
            'nomor_dokumen' => ['nullable', 'string', 'max:100', 'unique:dokumen_proyek,nomor_dokumen,'.$dokumenProyek->getKey()],
            'kategori_dokumen_id' => ['nullable', 'exists:kategori_dokumen,id'],
            'progress_proyek_id' => ['nullable', 'exists:progress_proyek,id'],
            'nama_dokumen' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'lock_version' => ['required', 'integer', 'min:0'],
        ]);

        $project = Proyek::findOrFail($validated['proyek_id']);
        Gate::authorize('create', [DokumenProyek::class, $project]);
        $this->ensureProgressBelongsToProject($validated['progress_proyek_id'] ?? null, $project->getKey());
        DB::transaction(function () use ($dokumenProyek, $validated, $project): void {
            $document = DokumenProyek::query()
                ->whereKey($dokumenProyek->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('update', $document);

            if ($document->lock_version !== (int) $validated['lock_version']) {
                abort(409, 'Dokumen telah diubah oleh pengguna lain. Muat ulang halaman sebelum menyimpan.');
            }

            $category = KategoriDokumen::query()
                ->whereKey($validated['kategori_dokumen_id'])
                ->lockForUpdate()
                ->firstOrFail();
            if (Schema::hasColumn('kategori_dokumen', 'status')
                && $category->status !== 'active'
                && $category->getKey() !== $document->kategori_dokumen_id) {
                throw ValidationException::withMessages([
                    'kategori_dokumen_id' => 'Kategori nonaktif tidak dapat dipilih untuk dokumen lain.',
                ]);
            }

            $before = $document->only(['nomor_dokumen', 'nama_dokumen', 'deskripsi', 'proyek_id', 'kategori_dokumen_id', 'progress_proyek_id', 'status_verifikasi']);
            $updates = collect($validated)->only([
                'nomor_dokumen',
                'proyek_id',
                'kategori_dokumen_id',
                'progress_proyek_id',
                'nama_dokumen',
                'deskripsi',
            ])->all();
            if (empty($updates['nomor_dokumen'])) {
                unset($updates['nomor_dokumen']);
            }
            if (empty($updates['kategori_dokumen_id'])) {
                unset($updates['kategori_dokumen_id']);
            }
            $document->fill($updates);
            $document->status_verifikasi = DokumenVerificationStatus::PendingReview;
            $document->verification_cycle++;
            $document->lock_version++;
            $document->save();

            ActivityLog::record(
                'document_metadata_updated',
                'Metadata dokumen diperbarui dan dikirim kembali untuk pemeriksaan.',
                $document,
                properties: [
                    'project_id' => $project->getKey(),
                    'category_id' => $document->kategori_dokumen_id,
                    'before' => $before,
                    'after' => $document->fresh()->only(['nomor_dokumen', 'nama_dokumen', 'deskripsi', 'proyek_id', 'kategori_dokumen_id', 'progress_proyek_id', 'status_verifikasi']),
                ]
            );
        });

        return redirect()->route('dokumen-proyek.show', $dokumenProyek)->with('success', 'Dokumen proyek berhasil diperbarui.');
    }

    public function destroy(DokumenProyek $dokumenProyek): RedirectResponse
    {
        Gate::authorize('delete', $dokumenProyek);

        $paths = $dokumenProyek->versiDokumen()->pluck('path_file')->all();

        DB::transaction(function () use ($dokumenProyek): void {
            ActivityLog::record(
                'document_deleted',
                'Dokumen proyek dan metadata versinya dihapus.',
                $dokumenProyek,
                properties: [
                    'project_id' => $dokumenProyek->proyek_id,
                    'category_id' => $dokumenProyek->kategori_dokumen_id,
                    'before' => $dokumenProyek->only(['nomor_dokumen', 'nama_dokumen', 'proyek_id', 'kategori_dokumen_id', 'status_verifikasi']),
                ]
            );
            $dokumenProyek->delete();
        });

        if ($paths !== [] && ! $this->fileService->cleanup('local', $paths)) {
            return redirect()->route('dokumen-proyek.index')
                ->with('error', 'Metadata terhapus, tetapi sebagian file gagal dibersihkan.');
        }

        return redirect()->route('dokumen-proyek.index')->with('success', 'Dokumen proyek berhasil dihapus.');
    }

    private function visibleProjects(User $user)
    {
        return $this->visibleProjectQuery($user)
            ->orderBy('nama_proyek')
            ->get();
    }

    private function visibleProjectQuery(User $user): Builder
    {
        $query = Proyek::query()->with('klien');

        return ProjectAccess::scopeProjects($query, $user);
    }

    private function visibleDocuments(User $user): Builder
    {
        return $this->applyVisibility(DokumenProyek::query(), $user);
    }

    private function visibleProgress(User $user)
    {
        return ProgressProyek::query()
            ->with('proyek')
            ->whereIn('proyek_id', $this->visibleProjects($user)->pluck('id'))
            ->latest('tanggal_laporan')
            ->get();
    }

    private function applyVisibility(Builder $query, User $user): Builder
    {
        if (! ProjectAccess::hasOperationalAccess($user)) {
            $query->whereIn('proyek_id', ProjectAssignment::query()
                ->where('user_id', $user->getKey())
                ->where('status', 'active')
                ->select('project_id'));
        }

        return $query;
    }

    private function visibleCategories(int $projectId): int
    {
        return KategoriDokumen::query()->active()
            ->whereHas('dokumenProyek', fn (Builder $documentQuery) => $documentQuery->where('proyek_id', $projectId))
            ->count();
    }

    private function ensureProgressBelongsToProject(?int $progressId, int $projectId): void
    {
        if ($progressId !== null && ! ProgressProyek::query()
            ->whereKey($progressId)
            ->where('proyek_id', $projectId)
            ->exists()) {
            abort(422, 'Laporan progress tidak terkait dengan proyek yang dipilih.');
        }
    }
}
