<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Proyek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChecklistItemController extends Controller
{
    public function index(Proyek $proyek): View
    {
        $this->authorizeProject($proyek);

        return view('checklist.index', [
            'proyek' => $proyek,
            'items' => ChecklistItem::whereBelongsTo($proyek)
                ->with('user')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request, Proyek $proyek): RedirectResponse
    {
        $this->authorizeProject($proyek);

        $data = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'level_urgent' => ['required', 'in:Prioritas I,Prioritas II,Prioritas III,High Urgent,Low Urgent'],
            'deadline' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        $proyek->checklistItems()->create([
            ...$data,
            'user_id' => Auth::id(),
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
                'kategori' => ['nullable', 'string', 'max:100'],
                'level_urgent' => ['sometimes', 'required', 'in:Prioritas I,Prioritas II,Prioritas III,High Urgent,Low Urgent'],
                'deadline' => ['nullable', 'date'],
                'catatan' => ['nullable', 'string'],
                'is_completed' => ['sometimes', 'boolean'],
            ]);

            $checklist->update($validated);
        } else {
            // Staf Teknis / Pengawas Lapangan hanya boleh mencentang status selesai pada item milik anggota lain
            $validated = $request->validate([
                'is_completed' => ['required', 'boolean'],
            ]);

            $checklist->update($validated);
        }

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
}
