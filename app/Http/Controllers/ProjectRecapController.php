<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectRecapController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Proyek::class);

        $projects = Proyek::query()
            ->with([
                'klien',
                'jenisPekerjaan',
                'progressProyek' => fn ($query) => $query->orderByDesc('tanggal_laporan')->orderByDesc('id'),
            ])
            ->withCount('contracts')
            ->withSum('contracts', 'contract_value')
            ->orderBy('nama_proyek')
            ->get();

        $contractTotal = $projects->sum(function (Proyek $project): float {
            if ($project->contracts_count > 0) {
                return (float) ($project->contracts_sum_contract_value ?? 0);
            }

            return (float) ($project->nilai_kontrak ?? 0);
        });

        return view('project-recap.index', [
            'projects' => $projects,
            'projectCount' => $projects->count(),
            'budgetTotal' => $projects->sum(fn (Proyek $project): float => (float) ($project->anggaran ?? 0)),
            'contractTotal' => $contractTotal,
        ]);
    }
}
