<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use Illuminate\View\View;

class ProjectRabController extends Controller
{
    public function show(Proyek $proyek): View
    {
        $this->authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan', 'contracts']);

        return view('project-rab.show', compact('proyek'));
    }
}
