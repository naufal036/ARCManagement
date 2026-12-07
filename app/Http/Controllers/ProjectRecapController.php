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
            ->with(['klien', 'jenisPekerjaan'])
            ->withSum('contracts', 'contract_value')
            ->withMax('progressProyek', 'persentase_progress')
            ->orderBy('nama_proyek')
            ->get();

        return view('project-recap.index', [
            'projects' => $projects,
            'projectCount' => $projects->count(),
            'budgetTotal' => $projects->sum(fn (Proyek $project): float => (float) ($project->anggaran ?? 0)),
            'contractTotal' => $projects->sum(fn (Proyek $project): float => (float) ($project->contracts_sum_contract_value ?? 0)),
        ]);
    }
}
