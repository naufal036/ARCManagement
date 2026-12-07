<?php

namespace App\Http\Controllers;

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectSelectionController extends Controller
{
    /** @var array<string, array{label: string, description: string, route: string, parameter: string|null}> */
    private const TARGETS = [
        'rab' => ['label' => 'RAB', 'description' => 'Pilih proyek untuk membuka rencana anggaran biaya.', 'route' => 'project-rab.show', 'parameter' => null],
        'rekapitulasi' => ['label' => 'Rekapitulasi', 'description' => 'Pilih proyek untuk membuka ringkasan anggaran dan kontrak.', 'route' => 'project-rab.show', 'parameter' => null],
        'jadwal-kegiatan' => ['label' => 'Jadwal Kegiatan', 'description' => 'Pilih proyek untuk melihat jadwal dan milestone pekerjaan.', 'route' => 'project-schedule.show', 'parameter' => null],
        'progress-perencanaan' => ['label' => 'Progress Perencanaan', 'description' => 'Pilih proyek untuk melihat progress perencanaan yang terkait.', 'route' => 'progress-proyek.index', 'parameter' => 'project_id'],
        'dokumen' => ['label' => 'Dokumen', 'description' => 'Pilih proyek untuk mengakses dokumen proyek secara aman.', 'route' => 'dokumen-proyek.index', 'parameter' => 'proyek_id'],
        'laporan-pengawasan' => ['label' => 'Laporan Pengawasan', 'description' => 'Pilih proyek untuk membuka laporan pengawasan lapangan.', 'route' => 'laporan-pengawasan.index', 'parameter' => 'project_id'],
        'progress-pengawasan' => ['label' => 'Progress Pengawasan', 'description' => 'Pilih proyek untuk memantau progress pengawasan.', 'route' => 'progress-proyek.index', 'parameter' => 'project_id'],
        'foto-dokumentasi' => ['label' => 'Foto Dokumentasi', 'description' => 'Pilih proyek untuk membuka galeri dokumentasi lapangan.', 'route' => 'weekly-documentation.index', 'parameter' => 'project_id'],
    ];

    public function index(Request $request, string $target): View
    {
        abort_unless(isset(self::TARGETS[$target]), 404);
        Gate::authorize('viewAny', Proyek::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'year' => ['nullable', 'integer', 'min:1900', 'max:2200'], 'status' => ['nullable', 'string', 'max:50']]);
        $projectsQuery = $this->accessibleProjects()->with(['klien', 'jenisPekerjaan'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $nestedQuery): Builder => $nestedQuery->where('nama_proyek', 'like', "%{$search}%")->orWhere('kode_proyek', 'like', "%{$search}%"));
            })
            ->when($filters['year'] ?? null, fn (Builder $query, int $year): Builder => $query->whereYear('tanggal_mulai', $year))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->orderByDesc('created_at')->orderBy('nama_proyek');
        $years = $this->accessibleProjects()->get(['tanggal_mulai'])->pluck('tanggal_mulai')->filter()->map(fn ($date): int => Carbon::parse($date)->year)->unique()->sortDesc()->values();

        return view('project-selection.index', ['target' => $target, 'targetDefinition' => self::TARGETS[$target], 'projects' => $projectsQuery->paginate(12)->withQueryString(), 'years' => $years, 'statuses' => $this->accessibleProjects()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status'), 'filters' => $filters]);
    }

    public function open(string $target, Proyek $proyek): RedirectResponse
    {
        abort_unless(isset(self::TARGETS[$target]), 404);
        Gate::authorize('view', $proyek);
        $definition = self::TARGETS[$target];
        $parameters = $definition['parameter'] === null ? $proyek : [$definition['parameter'] => $proyek->id];

        return redirect()->route($definition['route'], $parameters);
    }

    private function accessibleProjects(): Builder
    {
        $role = auth()->user()?->role?->name;

        return Proyek::query()->when(! in_array($role, ['Admin', 'Direktur', 'Manager', 'Staff Teknik', 'Staff Administrasi', 'Staf Teknis'], true), fn (Builder $query): Builder => $query->whereIn('id', ProjectAssignment::query()->where('user_id', auth()->id())->select('project_id')));
    }
}
