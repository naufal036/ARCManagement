<?php

namespace App\Http\Controllers;

use App\Models\DokumenProyek;
use App\Models\JenisPekerjaan;
use App\Models\KategoriDokumen;
use App\Models\Klien;
use App\Models\Proyek;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProyekController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Proyek::class);
        $search = trim((string) $request->input('search', ''));
        $query = Proyek::query()
            ->with(['klien', 'jenisPekerjaan'])
            ->withMax('progressProyek', 'persentase_progress');

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $query->whereHas('projectAssignments', fn (Builder $assignmentQuery) => $assignmentQuery->where('user_id', $request->user()->getKey()));
        }

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('nama_proyek', 'like', '%'.$search.'%')
                    ->orWhere('kode_proyek', 'like', '%'.$search.'%')
                    ->orWhereHas('klien', fn (Builder $clientQuery) => $clientQuery->where('nama_klien', 'like', '%'.$search.'%'));
            });
        }

        if ($request->filled('klien_id')) {
            $query->where('klien_id', $request->input('klien_id'));
        }

        if ($request->filled('jenis_pekerjaan_id')) {
            $query->where('jenis_pekerjaan_id', $request->input('jenis_pekerjaan_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('year')) {
            $query->whereYear('tanggal_mulai', (int) $request->input('year'));
        }

        $projectTypeAvailable = Schema::hasColumn('proyek', 'project_type');
        $statisticsQuery = Proyek::query()
            ->when($request->user()?->role?->name === 'Pengawas Lapangan', fn (Builder $statisticsQuery) => $statisticsQuery->whereHas('projectAssignments', fn (Builder $assignmentQuery) => $assignmentQuery->where('user_id', $request->user()->getKey())))
            ->selectRaw('COUNT(*) as total');

        if ($projectTypeAvailable) {
            $statisticsQuery
                ->selectRaw('COUNT(CASE WHEN project_type = ? THEN 1 END) as perencanaan', ['Perencanaan'])
                ->selectRaw('COUNT(CASE WHEN project_type = ? THEN 1 END) as pengawasan', ['Pengawasan']);
        } else {
            $statisticsQuery
                ->selectRaw('0 as perencanaan')
                ->selectRaw('0 as pengawasan');
        }

        $projectStatistics = $statisticsQuery->first();

        return view('proyek.index', [
            'proyek' => $query->latest()->paginate(10)->withQueryString(),
            'totalProyek' => (int) ($projectStatistics->total ?? 0),
            'proyekPerencanaan' => (int) ($projectStatistics->perencanaan ?? 0),
            'proyekPengawasan' => (int) ($projectStatistics->pengawasan ?? 0),
            'projectTypeAvailable' => $projectTypeAvailable,
            'projectFieldsAvailable' => $this->availableProjectFields(),
            'klien' => Klien::orderBy('nama_klien')->get(['id', 'nama_klien']),
            'jenisPekerjaan' => JenisPekerjaan::orderBy('nama_pekerjaan')->get(['id', 'nama_pekerjaan']),
            'statuses' => Proyek::query()->select('status')->distinct()->orderBy('status')->pluck('status'),
            'years' => Proyek::query()->whereNotNull('tanggal_mulai')->pluck('tanggal_mulai')->map(fn ($d) => (int) Carbon::parse($d)->format('Y'))->unique()->values(),
            'filters' => [
                'search' => $search,
                'klien_id' => $request->input('klien_id'),
                'jenis_pekerjaan_id' => $request->input('jenis_pekerjaan_id'),
                'status' => $request->input('status'),
                'year' => $request->input('year'),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Proyek::class);

        return view('proyek.create', [
            'klien' => Klien::orderBy('nama_klien')->get(),
            'jenisPekerjaan' => JenisPekerjaan::query()->where('is_active', true)->orderBy('nama_pekerjaan')->get(),
            'selectedKlienId' => $request->input('klien_id'),
            'selectedJenisPekerjaanId' => $request->input('jenis_pekerjaan_id'),
            'projectTypeAvailable' => Schema::hasColumn('proyek', 'project_type'),
            'projectFieldsAvailable' => $this->availableProjectFields(),
        ]);
    }

    public function show(Proyek $proyek): View
    {
        Gate::authorize('view', $proyek);

        return view('proyek.show', [
            'proyek' => $proyek->load([
                'klien',
                'jenisPekerjaan',
                'dokumenProyek.kategoriDokumen',
                'progressProyek' => fn ($query) => $query->latest('tanggal_laporan'),
                'contracts' => fn ($query) => $query->latest('contract_date'),
                'projectAssignments.user',
            ]),
            'projectTypeAvailable' => Schema::hasColumn('proyek', 'project_type'),
            'folderCategories' => collect(['BIMTEK', 'BKU', 'CCO', 'FOTO', 'GAMBAR', 'PROGRES', 'RAB', 'SURVEY', 'TERMIN'])
                ->map(function (string $name) use ($proyek): array {
                    $category = KategoriDokumen::query()->where('nama_kategori', $name)->first();
                    $fileCount = $proyek->dokumenProyek->filter(
                        fn (DokumenProyek $document): bool => strcasecmp($document->kategoriDokumen?->nama_kategori ?? '', $name) === 0
                    )->count();

                    return [
                        'name' => $name,
                        'count' => $fileCount,
                        'category_id' => $category?->getKey(),
                    ];
                }),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Proyek::class);
        $validationRules = [
            'kode_proyek' => ['nullable', 'string', 'max:30', 'unique:proyek,kode_proyek'],
            'nama_proyek' => ['required', 'string', 'max:150'],
            'klien_id' => ['required', 'exists:klien,id'],
            'jenis_pekerjaan_id' => ['required', 'exists:jenis_pekerjaan,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'string', 'max:30'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        $validationRules = array_merge($validationRules, $this->availableProjectRules());

        $projectTypeAvailable = Schema::hasColumn('proyek', 'project_type');
        if ($projectTypeAvailable) {
            $validationRules['project_type'] = ['nullable', 'in:Perencanaan,Pengawasan'];
        }

        $validated = $request->validate($validationRules);
        $ignoredFields = $this->submittedUnavailableProjectFields($request);

        if ($projectTypeAvailable) {
            $validated['project_type'] ??= 'Pengawasan';
        }
        if (empty($validated['kode_proyek'])) {
            $validated['kode_proyek'] = 'PRJ-'.Str::ulid();
        }

        $cover = $request->file('cover_image');
        unset($validated['cover_image']);
        $project = Proyek::create($validated);

        if ($cover !== null) {
            $project->update(['cover_image_path' => $cover->store('project-covers', 'public')]);
        }

        $redirect = Redirect::route('proyek.index')->with('status', 'proyek-created');
        if ($ignoredFields !== []) {
            $redirect->with('warning', 'Beberapa field tambahan belum disimpan karena kolomnya belum tersedia: '.implode(', ', $ignoredFields).'.');
        }

        return $redirect;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proyek $proyek): View
    {
        Gate::authorize('update', $proyek);

        return view('proyek.edit', [
            'proyek' => $proyek,
            'klien' => Klien::orderBy('nama_klien')->get(),
            'jenisPekerjaan' => JenisPekerjaan::query()
                ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereKey($proyek->jenis_pekerjaan_id))
                ->orderBy('nama_pekerjaan')
                ->get(),
            'projectTypeAvailable' => Schema::hasColumn('proyek', 'project_type'),
            'projectFieldsAvailable' => $this->availableProjectFields(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Proyek $proyek)
    {
        Gate::authorize('update', $proyek);
        $validationRules = [
            'kode_proyek' => ['required', 'string', 'max:30', 'unique:proyek,kode_proyek,'.$proyek->id],
            'nama_proyek' => ['required', 'string', 'max:150'],
            'klien_id' => ['required', 'exists:klien,id'],
            'jenis_pekerjaan_id' => ['required', 'exists:jenis_pekerjaan,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'string', 'max:30'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        $validationRules = array_merge($validationRules, $this->availableProjectRules());

        $projectTypeAvailable = Schema::hasColumn('proyek', 'project_type');
        if ($projectTypeAvailable) {
            $validationRules['project_type'] = ['nullable', 'in:Perencanaan,Pengawasan'];
        }

        $validated = $request->validate($validationRules);
        $ignoredFields = $this->submittedUnavailableProjectFields($request);

        $cover = $request->file('cover_image');
        unset($validated['cover_image']);
        if ($projectTypeAvailable) {
            $validated['project_type'] ??= $proyek->project_type ?: 'Pengawasan';
        }
        $proyek->update($validated);

        if ($cover !== null) {
            $oldCover = $proyek->cover_image_path;
            $proyek->update(['cover_image_path' => $cover->store('project-covers', 'public')]);

            if ($oldCover !== null) {
                Storage::disk('public')->delete($oldCover);
            }
        }

        $redirect = Redirect::route('proyek.index')->with('status', 'proyek-updated');
        if ($ignoredFields !== []) {
            $redirect->with('warning', 'Beberapa field tambahan belum disimpan karena kolomnya belum tersedia: '.implode(', ', $ignoredFields).'.');
        }

        return $redirect;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proyek $proyek)
    {
        Gate::authorize('delete', $proyek);
        if (
            $proyek->contracts()->exists()
            || $proyek->projectAssignments()->exists()
            || $proyek->dokumenProyek()->exists()
            || $proyek->progressProyek()->exists()
        ) {
            return Redirect::route('proyek.index')
                ->withErrors(['proyek' => 'Proyek tidak dapat dihapus karena masih memiliki kontrak, penugasan, dokumen, atau laporan progress.']);
        }

        $cover = $proyek->cover_image_path;
        $proyek->delete();

        if ($cover !== null) {
            Storage::disk('public')->delete($cover);
        }

        return Redirect::route('proyek.index')->with('status', 'proyek-deleted');
    }

    public function removeCover(Proyek $proyek): RedirectResponse
    {
        Gate::authorize('update', $proyek);
        $cover = $proyek->cover_image_path;
        $proyek->update(['cover_image_path' => null]);

        if ($cover !== null) {
            Storage::disk('public')->delete($cover);
        }

        return Redirect::route('proyek.edit', $proyek)->with('status', 'proyek-cover-deleted');
    }

    private function availableProjectRules(): array
    {
        $rules = [
            'anggaran' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'nama_kegiatan' => ['nullable', 'string', 'max:255'],
            'instansi' => ['nullable', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'kabupaten_kota' => ['nullable', 'string', 'max:150'],
            'provinsi' => ['nullable', 'string', 'max:150'],
            'waktu_pengerjaan' => ['nullable', 'integer', 'min:1'],
            'nama_kontrak' => ['nullable', 'string', 'max:255'],
            'nilai_kontrak' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'drive_url' => ['nullable', 'url', 'max:2048'],
        ];

        return array_filter($rules, fn (string $column): bool => Schema::hasColumn('proyek', $column), ARRAY_FILTER_USE_KEY);
    }

    private function availableProjectFields(): array
    {
        return array_fill_keys(array_keys($this->availableProjectRules()), true) + array_fill_keys([
            'anggaran', 'nama_kegiatan', 'instansi', 'lokasi', 'kabupaten_kota', 'provinsi', 'waktu_pengerjaan', 'nama_kontrak', 'nilai_kontrak', 'drive_url',
        ], false);
    }

    private function submittedUnavailableProjectFields(Request $request): array
    {
        $fields = ['anggaran', 'nama_kegiatan', 'instansi', 'lokasi', 'kabupaten_kota', 'provinsi', 'waktu_pengerjaan', 'nama_kontrak', 'nilai_kontrak', 'drive_url'];

        return array_values(array_filter(
            $fields,
            fn (string $field): bool => $request->filled($field) && ! Schema::hasColumn('proyek', $field),
        ));
    }
}
