<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\DokumenProyek;
use App\Models\JenisPekerjaan;
use App\Models\Klien;
use App\Models\ProgressProyek;
use App\Models\ProjectAssignment;
use App\Models\ProjectTask;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isFullAccess = $user->role?->name !== null
            && in_array($user->role->name, ['Admin', 'Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Staff Administrasi'], true);

        $visibleProjects = Proyek::query()
            ->when(! $isFullAccess, fn ($query) => $query->whereHas('projectAssignments', fn ($assignmentQuery) => $assignmentQuery->where('user_id', $user->id)));
        $projectIds = (clone $visibleProjects)->pluck('id');

        try {
            $ringkasanProyekView = DB::table('vw_ringkasan_proyek')
                ->selectRaw('vw_ringkasan_proyek.*, fn_status_kesehatan_proyek(proyek_id) AS indikator_jadwal')
                ->whereIn('proyek_id', $projectIds)
                ->orderByDesc('proyek_id')
                ->get();
            $kinerjaTimView = DB::table('vw_kinerja_tugas_tim')
                ->whereIn('proyek_id', $projectIds)
                ->when(! $isFullAccess, fn ($query) => $query->where('user_id', $user->id))
                ->orderBy('nama_proyek')
                ->orderBy('nama_anggota')
                ->get();
        } catch (QueryException) {
            [$ringkasanProyekView, $kinerjaTimView] = $this->buildDashboardFallback($projectIds, $user->id, $isFullAccess);
        }

        return view('dashboard', [
            'totalProyek' => $projectIds->count(),
            'totalKlien' => Klien::whereIn('id', (clone $visibleProjects)->select('klien_id'))->count(),
            'totalJenisPekerjaan' => JenisPekerjaan::whereIn('id', (clone $visibleProjects)->select('jenis_pekerjaan_id'))->count(),
            'totalKontrak' => Contract::whereIn('project_id', $projectIds)->count(),
            'totalDokumen' => DokumenProyek::whereIn('proyek_id', $projectIds)->count(),
            'totalProgress' => ProgressProyek::whereIn('proyek_id', $projectIds)->count(),
            'proyekAktif' => (clone $visibleProjects)
                ->whereNotIn('status', ['Selesai', 'Batal'])
                ->count(),
            'totalAnggota' => ! $isFullAccess ? 1 : User::count(),
            'jumlahProyekPerStatus' => (clone $visibleProjects)
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->orderBy('status')
                ->get(),
            'proyekTerbaru' => (clone $visibleProjects)->with('klien')
                ->withMax('progressProyek', 'persentase_progress')
                ->latest()
                ->take(5)
                ->get(),
            'progressTerbaru' => ProgressProyek::with(['proyek', 'user'])
                ->whereIn('proyek_id', $projectIds)
                ->latest('tanggal_laporan')
                ->take(5)
                ->get(),
            'ringkasanProyekView' => $ringkasanProyekView,
            'kinerjaTimView' => $kinerjaTimView,
            'isFieldSupervisor' => $user->role?->name === 'Pengawas Lapangan',
        ]);
    }

    /** @return array{0: Collection, 1: Collection} */
    private function buildDashboardFallback(object $projectIds, int $userId, bool $isFullAccess): array
    {
        $projects = Proyek::query()->with([
            'klien',
            'progressProyek',
            'contracts',
            'dokumenProyek',
            'projectAssignments.user',
            'projectAssignments.projectTasks',
        ])->whereIn('id', $projectIds)->get();

        $summary = $projects->map(function (Proyek $project): object {
            $latestProgress = $project->progressProyek->max('persentase_progress') ?? 0;
            $indicator = $project->status === 'Selesai' || $latestProgress >= 100
                ? 'Selesai'
                : ($project->tanggal_selesai?->isPast() ? 'Terlambat' : 'Sesuai Jadwal');

            return (object) [
                'proyek_id' => $project->id,
                'kode_proyek' => $project->kode_proyek,
                'nama_proyek' => $project->nama_proyek,
                'nama_klien' => $project->klien?->nama_klien,
                'total_nilai_kontrak_awal' => $project->contracts->sum('contract_value'),
                'dokumen_disetujui' => $project->dokumenProyek->where('status_verifikasi', 'approved')->count(),
                'jumlah_dokumen' => $project->dokumenProyek->count(),
                'jumlah_anggota_tim' => $project->projectAssignments->where('status', 'active')->count(),
                'progress_terakhir' => $latestProgress,
                'indikator_jadwal' => $indicator,
            ];
        });

        $team = $projects->flatMap(function (Proyek $project) use ($userId, $isFullAccess): array {
            return $project->projectAssignments
                ->when(! $isFullAccess, fn ($assignments) => $assignments->where('user_id', $userId))
                ->map(function (ProjectAssignment $assignment) use ($project): object {
                    $tasks = $assignment->projectTasks;
                    $completed = $tasks->where('status', 'completed')->count();

                    return (object) [
                        'nama_anggota' => $assignment->user?->name ?? 'Pengguna',
                        'nama_role' => $assignment->user?->role?->name,
                        'nama_proyek' => $project->nama_proyek,
                        'kode_proyek' => $project->kode_proyek,
                        'role_in_project' => $assignment->role_in_project,
                        'total_tugas' => $tasks->count(),
                        'tugas_selesai' => $completed,
                        'tugas_berjalan' => $tasks->whereNotIn('status', ['completed', 'cancelled'])->count(),
                        'tugas_terlambat' => $tasks->filter(fn (ProjectTask $task): bool => $task->status !== 'completed' && $task->due_date?->isPast())->count(),
                    ];
                })->all();
        });

        return [$summary, collect($team)];
    }
}
