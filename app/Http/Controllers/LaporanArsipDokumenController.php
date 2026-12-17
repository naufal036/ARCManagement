<?php

namespace App\Http\Controllers;

use App\Enums\DokumenVerificationStatus;
use App\Exports\DokumenArsipWorkbookExport;
use App\Models\KategoriDokumen;
use App\Services\DokumenArsipReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanArsipDokumenController extends Controller
{
    public function __construct(private readonly DokumenArsipReportService $reportService) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $user = $request->user();
        $user?->loadMissing('role');

        $isFullAccess = in_array($user?->role?->name, ['Admin', 'Direktur', 'Manager', 'Staff Administrasi'], true);
        $documents = $this->reportService->documents($user, $filters);
        $activities = $this->reportService->activities($user, $filters);
        $projects = $this->reportService->projects($user)->get(['id', 'nama_proyek']);
        $accessibleProjectIds = $projects->pluck('id');

        $categoryColumns = ['id', 'nama_kategori'];
        if (Schema::hasColumn('kategori_dokumen', 'kode_kategori')) {
            $categoryColumns[] = 'kode_kategori';
        }

        // Mengambil rekap versi & ukuran file dari Database VIEW `vw_arsip_dokumen_lengkap`.
        $arsipViewSummary = DB::getDriverName() === 'sqlite'
            ? DB::table('dokumen_proyek AS dp')
                ->leftJoin('versi_dokumen AS vd', 'vd.dokumen_proyek_id', '=', 'dp.id')
                ->whereIn('dp.proyek_id', $accessibleProjectIds)
                ->when($filters['project_id'] ?? null, fn ($query, $projectId) => $query->where('dp.proyek_id', (int) $projectId))
                ->selectRaw('
                    COUNT(DISTINCT dp.id) AS total_dokumen,
                    COUNT(vd.id) AS total_versi_file,
                    COALESCE(SUM(vd.ukuran_file), 0) AS total_ukuran_byte
                ')
                ->first()
            : DB::table('vw_arsip_dokumen_lengkap')
                ->whereIn('proyek_id', $accessibleProjectIds)
                ->when($filters['project_id'] ?? null, fn ($query, $projectId) => $query->where('proyek_id', (int) $projectId))
                ->selectRaw('
                    COUNT(*) AS total_dokumen,
                    COALESCE(SUM(total_versi), 0) AS total_versi_file,
                    COALESCE(SUM(ukuran_file), 0) AS total_ukuran_byte
                ')
                ->first();

        $paginatedDocuments = $documents->paginate(15)->withQueryString();
        $paginatedActivities = $activities->paginate(10, ['*'], 'activity_page')->withQueryString();
        $summary = $this->reportService->summary($user, $filters);
        $categories = KategoriDokumen::query()->orderBy('nama_kategori')->get($categoryColumns);
        $uploaders = $this->reportService->uploaders($user)->get(['id', 'name']);

        // Memanggil Stored Procedure `sp_rekap_dokumen_per_kategori(proyek_id)`
        $spProjectId = ! empty($filters['project_id'])
            ? (int) $filters['project_id']
            : ($isFullAccess ? 0 : (int) ($accessibleProjectIds->first() ?? 0));

        $rekapKategoriProcedure = DB::getDriverName() === 'sqlite'
            ? collect()
            : DB::select('CALL sp_rekap_dokumen_per_kategori(?)', [$spProjectId]);

        return view('laporan-arsip-dokumen.index', [
            'documents' => $paginatedDocuments,
            'activities' => $paginatedActivities,
            'summary' => $summary,
            'projects' => $projects,
            'categories' => $categories,
            'users' => $uploaders,
            'statuses' => array_values(array_filter(DokumenVerificationStatus::cases(), fn ($status) => $status !== DokumenVerificationStatus::Draft)),
            'filters' => $filters,
            'arsipViewSummary' => $arsipViewSummary,
            'rekapKategoriProcedure' => $rekapKategoriProcedure,
        ]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_unless(
            in_array($request->user()?->role?->name, ['Admin', 'Direktur', 'Manager', 'Staff Administrasi'], true),
            403,
            'Anda tidak memiliki izin untuk mengunduh laporan Excel.'
        );

        $filters = $this->validatedFilters($request);
        $user = $request->user();
        $export = new DokumenArsipWorkbookExport(
            $this->reportService->documents($user, $filters),
            $this->reportService->activities($user, $filters)
        );

        return Excel::download($export, 'laporan-arsip-dokumen-'.now()->format('Ymd-His').'.xlsx');
    }

    public function exportPdf(Request $request): Response
    {
        abort_unless(
            in_array($request->user()?->role?->name, ['Admin', 'Direktur', 'Manager', 'Staff Administrasi'], true),
            403,
            'Anda tidak memiliki izin untuk mengunduh laporan PDF.'
        );

        $filters = $this->validatedFilters($request);
        $user = $request->user();
        $documents = $this->reportService->documents($user, $filters)->get();
        $activities = $this->reportService->activities($user, $filters)->get();

        return Pdf::loadView('laporan-arsip-dokumen.pdf', [
            'documents' => $documents,
            'activities' => $activities,
            'summary' => $this->reportService->summary($user, $filters),
            'filters' => $filters,
        ])->setPaper('a4', 'landscape')
            ->download('laporan-arsip-dokumen-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'project_id' => ['nullable', 'integer', 'exists:proyek,id'],
            'category_id' => ['nullable', 'integer', 'exists:kategori_dokumen,id'],
            'status' => ['nullable', Rule::in(DokumenVerificationStatus::values())],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'period' => ['nullable', Rule::in(['all', 'uploaded', 'revised', 'approved', 'rejected'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }
}
