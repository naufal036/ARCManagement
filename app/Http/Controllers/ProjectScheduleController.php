<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use Illuminate\View\View;

class ProjectScheduleController extends Controller
{
    public function show(Proyek $proyek): View
    {
        $this->authorize('view', $proyek);
        $proyek->load([
            'klien',
            'jenisPekerjaan',
            'progressProyek' => fn ($query) => $query->latest('tanggal_laporan'),
            'checklistItems.user',
        ]);
        $items = $proyek->checklistItems;
        $totalItems = $items->count();
        $completedItems = $items->where('status', 'completed')->count();

        return view('project-schedule.show', [
            'proyek' => $proyek,
            'checklistItems' => $items,
            'items' => $items,
            'checklistStats' => [
                'total' => $totalItems,
                'completed' => $completedItems,
                'in_progress' => $items->where('status', 'in_progress')->count(),
                'not_started' => $items->where('status', 'not_started')->count(),
                'percentage' => $totalItems > 0 ? round($completedItems / $totalItems * 100, 2) : 0.0,
            ],
        ]);
    }
}
