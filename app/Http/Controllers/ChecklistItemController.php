<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Proyek;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChecklistItemController extends Controller
{
    public function index(Proyek $proyek): View
    {
        $this->authorizeProject($proyek);
        $items = ChecklistItem::whereBelongsTo($proyek)
            ->with('user')
            ->latest()
            ->get();

        return view('checklist.index', [
            'proyek' => $proyek,
            'items' => $items,
            'checklistStats' => $this->stats($items),
        ]);
    }

    public function store(Request $request, Proyek $proyek): RedirectResponse
    {
        $this->authorizeProject($proyek);

        $data = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
            'status' => ['required', 'in:not_started,in_progress,completed'],
        ]);

        $proyek->checklistItems()->create([
            ...$data,
            'user_id' => Auth::id(),
            'is_completed' => $data['status'] === 'completed',
        ]);

        return back()->with('success', 'Checklist berhasil ditambahkan.');
    }

    public function update(Request $request, Proyek $proyek, ChecklistItem $checklist): RedirectResponse
    {
        abort_unless($checklist->proyek_id === $proyek->id, 404);
        $this->authorizeProject($proyek);

        $role = Auth::user()?->role?->name;
        $isManager = in_array($role, ['Admin', 'Direktur', 'Staff Administrasi'], true);
        $isOwner = $checklist->user_id === Auth::id();

        if ($isManager || $isOwner) {
            $validated = $request->validate([
                'nama_kegiatan' => ['sometimes', 'required', 'string', 'max:255'],
                'catatan' => ['nullable', 'string', 'max:5000'],
                'deadline' => ['nullable', 'date'],
                'status' => ['sometimes', 'required', 'in:not_started,in_progress,completed'],
            ]);
        } else {
            $validated = $request->validate([
                'status' => ['required', 'in:not_started,in_progress,completed'],
            ]);
        }

        if (array_key_exists('status', $validated)) {
            $validated['is_completed'] = $validated['status'] === 'completed';
        }
        $checklist->update($validated);

        return back()->with('success', 'Checklist diperbarui.');
    }

    public function destroy(Proyek $proyek, ChecklistItem $checklist): RedirectResponse
    {
        abort_unless($checklist->proyek_id === $proyek->id, 404);

        $role = Auth::user()?->role?->name;
        abort_unless(in_array($role, ['Admin', 'Staff Administrasi'], true), 403, 'Anda tidak memiliki izin untuk menghapus item checklist.');

        $checklist->delete();

        return back()->with('success', 'Checklist dihapus.');
    }

    private function authorizeProject(Proyek $proyek): void
    {
        $role = Auth::user()?->role?->name;

        if (in_array($role, ['Admin', 'Direktur', 'Staff Administrasi'], true)) {
            return;
        }

        $hasAssignment = $proyek->projectAssignments()
            ->where('user_id', Auth::id())
            ->exists();

        abort_unless(
            in_array($role, ['Staf Teknis', 'Pengawas Lapangan'], true) && $hasAssignment,
            403,
            'Anda tidak memiliki akses ke checklist proyek ini.'
        );
    }

    /**
     * @param  Collection<int, ChecklistItem>  $items
     * @return array{total: int, completed: int, in_progress: int, not_started: int, percentage: float}
     */
    private function stats(EloquentCollection $items): array
    {
        $total = $items->count();
        $completed = $items->where('status', 'completed')->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'in_progress' => $items->where('status', 'in_progress')->count(),
            'not_started' => $items->where('status', 'not_started')->count(),
            'percentage' => $total > 0 ? round($completed / $total * 100, 2) : 0.0,
        ];
    }
}
