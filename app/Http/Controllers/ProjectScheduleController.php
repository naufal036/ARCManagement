<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use Illuminate\View\View;

class ProjectScheduleController extends Controller
{
    public function show(Proyek $proyek): View
    {
        $this->authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan', 'progressProyek' => fn ($query) => $query->latest('tanggal_progress'), 'checklistItems']);

        return view('project-schedule.show', compact('proyek'));
    }
}
