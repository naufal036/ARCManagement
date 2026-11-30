<?php

namespace App\Http\Controllers;

use App\Models\ProgressDokumentasi;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProgressProyekController extends Controller
{
    // Menampilkan daftar laporan progress proyek
    public function index(Request $request)
    {
        $projects = $this->accessibleProjects();
        $progressProyek = ProgressProyek::with(['user', 'proyek'])
            ->whereIn('proyek_id', $projects->pluck('id'))
            ->latest('tanggal_laporan')
            ->get();

        $proyeks = $projects;
        $selectedProject = $request->filled('project_id')
            ? $proyeks->firstWhere('id', (int) $request->integer('project_id'))
            : $proyeks->first();

        return view('progress-proyek.index', [
            'progressProyek' => $progressProyek,
            'proyeks' => $proyeks,
            'selectedProject' => $selectedProject,
            'sCurve' => $this->buildSCurve($selectedProject),
        ]);
    }

    private function buildSCurve(?Proyek $project): array
    {
        if ($project === null || $project->tanggal_mulai === null || $project->tanggal_selesai === null) {
            return [
                'labels' => [],
                'planned' => [],
                'actual' => [],
                'currentWeek' => 0,
                'plannedProgress' => null,
                'actualProgress' => 0,
                'deviation' => null,
                'pendingReports' => null,
                'baselineLabel' => 'Estimasi linear belum dapat dihitung karena tanggal mulai dan tanggal selesai proyek belum lengkap.',
            ];
        }

        $start = Carbon::parse($project->tanggal_mulai)->startOfDay();
        $end = Carbon::parse($project->tanggal_selesai)->startOfDay();

        if ($end->lessThan($start)) {
            return [
                'labels' => [],
                'planned' => [],
                'actual' => [],
                'currentWeek' => 0,
                'plannedProgress' => null,
                'actualProgress' => 0,
                'deviation' => null,
                'pendingReports' => null,
                'baselineLabel' => 'Estimasi linear tidak dapat dihitung karena tanggal selesai mendahului tanggal mulai.',
            ];
        }

        $totalWeeks = max(2, (int) floor($start->diffInDays($end) / 7) + 1);
        $today = Carbon::today();
        $currentDate = $today->greaterThan($end) ? $end : $today;
        $currentWeek = $today->lt($start)
            ? 0
            : min($totalWeeks, (int) floor($start->diffInDays($currentDate) / 7) + 1);

        $reports = $project->progressProyek()
            ->orderBy('tanggal_laporan')
            ->get(['tanggal_laporan', 'persentase_progress']);

        $weeklyActual = array_fill(0, $totalWeeks, null);
        $reportedWeeks = [];

        foreach ($reports as $report) {
            $reportDate = Carbon::parse($report->tanggal_laporan);
            $week = min($totalWeeks - 1, max(0, (int) floor($start->diffInDays($reportDate) / 7)));
            $weeklyActual[$week] = max(0, min(100, (float) $report->persentase_progress));
            $reportedWeeks[$week] = true;
        }

        $labels = [];
        $planned = [];
        $actual = [];
        $latestActual = 0.0;

        for ($week = 0; $week < $totalWeeks; $week++) {
            $labels[] = 'Minggu '.($week + 1);
            $planned[] = round(($week / ($totalWeeks - 1)) * 100, 2);

            if ($weeklyActual[$week] !== null) {
                $latestActual = $weeklyActual[$week];
            }

            $actual[] = round($latestActual, 2);
        }

        $currentIndex = $currentWeek > 0 ? $currentWeek - 1 : 0;
        $plannedProgress = $currentWeek > 0 ? $planned[$currentIndex] : 0;
        $actualProgress = $currentWeek > 0 ? $actual[$currentIndex] : 0;

        return [
            'labels' => $labels,
            'planned' => $planned,
            'actual' => $actual,
            'currentWeek' => $currentWeek,
            'plannedProgress' => round($plannedProgress, 2),
            'actualProgress' => round($actualProgress, 2),
            'deviation' => round($actualProgress - $plannedProgress, 2),
            'pendingReports' => $currentWeek > 0 ? max(0, $currentWeek - count(array_filter(
                $reportedWeeks,
                fn (int $week): bool => $week < $currentWeek,
                ARRAY_FILTER_USE_KEY,
            ))) : 0,
            'baselineLabel' => 'Estimasi Linear dari tanggal mulai sampai selesai (bukan baseline kontrak resmi).',
        ];
    }

    // Menampilkan form untuk membuat laporan progress proyek baru
    public function create()
    {
        Gate::authorize('create', ProgressProyek::class);

        return view('progress-proyek.create', [
            'proyeks' => $this->accessibleProjects(),
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
        ]);
    }

    // Menyimpan laporan progress proyek baru ke database
    public function store(Request $request)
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
        ];
        if ($driveUrlAvailable) {
            $rules['drive_url'] = ['nullable', 'url', 'max:2048'];
        }
        $validated = $request->validate($rules);

        $this->authorizeProject((int) $validated['proyek_id']);
        $validated['user_id'] = Auth::id();

        if (! $driveUrlAvailable) {
            unset($validated['drive_url']);
        }
        $progress = ProgressProyek::create($validated);

        $redirect = redirect()
            ->route('progress-proyek.show', $progress->id)
            ->with('success', 'Laporan progress berhasil disimpan.');
        if (! $driveUrlAvailable) {
            $redirect->with('warning', 'Link Google Drive belum disimpan karena kolom drive_url belum tersedia pada schema database.');
        }

        return $redirect;
    }

    // Menampilkan detail laporan progress proyek tertentu
    public function show(ProgressProyek $progressProyek)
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
        ]);
    }

    public function edit(ProgressProyek $progressProyek)
    {
        Gate::authorize('update', $progressProyek);
        $this->authorizeProgress($progressProyek);

        return view('progress-proyek.edit', [
            'progress' => $progressProyek->load(['user', 'proyek']),
            'driveUrlAvailable' => Schema::hasColumn('progress_proyek', 'drive_url'),
        ]);
    }

    public function update(Request $request, ProgressProyek $progressProyek): RedirectResponse
    {
        Gate::authorize('update', $progressProyek);

        $driveUrlAvailable = Schema::hasColumn('progress_proyek', 'drive_url');
        $rules = [
            'tanggal_laporan' => ['required', 'date'],
            'persentase_progress' => ['required', 'numeric', 'min:0|max:100'],
            'uraian_pekerjaan' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'solusi' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
            'rencana_selanjutnya' => ['nullable', 'string'],
        ];
        if ($driveUrlAvailable) {
            $rules['drive_url'] = ['nullable', 'url', 'max:2048'];
        }
        $validated = $request->validate($rules);

        $this->authorizeProgress($progressProyek);
        unset($validated['drive_url']);
        if ($driveUrlAvailable) {
            $validated['drive_url'] = $request->input('drive_url');
        }
        $progressProyek->update($validated);

        $redirect = redirect()
            ->route('progress-proyek.show', $progressProyek)
            ->with('success', 'Laporan progress berhasil diperbarui.');
        if (! $driveUrlAvailable) {
            $redirect->with('warning', 'Link Google Drive belum disimpan karena kolom drive_url belum tersedia pada schema database.');
        }

        return $redirect;
    }

    public function destroy(ProgressProyek $progressProyek): RedirectResponse
    {
        Gate::authorize('delete', $progressProyek);
        $this->authorizeProgress($progressProyek);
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
                ->route('progress-proyek.index')
                ->with('error', 'Laporan berhasil dihapus, tetapi sebagian file dokumentasi gagal dibersihkan.');
        }

        return redirect()
            ->route('progress-proyek.index')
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
                ! in_array($role, ['Admin', 'Direktur', 'Staff Administrasi'], true),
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
}
