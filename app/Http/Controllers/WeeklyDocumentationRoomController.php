<?php

namespace App\Http\Controllers;

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use App\Models\WeeklyDocumentationRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WeeklyDocumentationRoomController extends Controller
{
    public function show(WeeklyDocumentation $weeklyDocumentation, WeeklyDocumentationRoom $room): View
    {
        $this->ensureSchemaReady();
        abort_unless($room->weekly_documentation_id === $weeklyDocumentation->getKey(), 404);
        $weeklyDocumentation->load('proyek');
        $this->authorizeProject($weeklyDocumentation->proyek);

        $this->ensureRoomSlots($weeklyDocumentation, $room);
        $room->load(['photos.uploader']);

        return view('weekly-documentation.room', [
            'weekly' => $weeklyDocumentation,
            'room' => $room,
            'slots' => $room->photos->take(4),
            'canEdit' => Auth::user()?->role?->name !== 'Direktur',
        ]);
    }

    public function store(Request $request, WeeklyDocumentation $weeklyDocumentation): RedirectResponse
    {
        $this->ensureSchemaReady();
        abort_if(Auth::user()?->role?->name === 'Direktur', 403, 'Direktur hanya memiliki akses pantau pada dokumentasi mingguan.');
        $weeklyDocumentation->load('proyek');
        $this->authorizeProject($weeklyDocumentation->proyek);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('weekly_documentation_rooms', 'name')
                    ->where(fn ($query) => $query->where('weekly_documentation_id', $weeklyDocumentation->getKey())),
            ],
        ], [
            'name.required' => 'Nama ruangan wajib diisi.',
            'name.unique' => 'Nama ruangan sudah ada pada minggu ini.',
        ]);

        $room = DB::transaction(function () use ($weeklyDocumentation, $validated): WeeklyDocumentationRoom {
            $room = WeeklyDocumentationRoom::create([
                'weekly_documentation_id' => $weeklyDocumentation->getKey(),
                'name' => trim($validated['name']),
                'created_by' => Auth::id(),
            ]);

            $this->ensureRoomSlots($weeklyDocumentation, $room);

            return $room;
        });

        return redirect()
            ->route('weekly-documentation.rooms.show', [$weeklyDocumentation, $room])
            ->with('success', 'Ruangan "'.$room->name.'" berhasil ditambahkan.');
    }

    public function update(Request $request, WeeklyDocumentation $weeklyDocumentation, WeeklyDocumentationRoom $room): RedirectResponse
    {
        $this->ensureSchemaReady();
        abort_if(Auth::user()?->role?->name === 'Direktur', 403, 'Direktur hanya memiliki akses pantau pada dokumentasi mingguan.');
        abort_unless($room->weekly_documentation_id === $weeklyDocumentation->getKey(), 404);
        $weeklyDocumentation->load('proyek');
        $this->authorizeProject($weeklyDocumentation->proyek);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('weekly_documentation_rooms', 'name')
                    ->where(fn ($query) => $query->where('weekly_documentation_id', $weeklyDocumentation->getKey()))
                    ->ignore($room->getKey()),
            ],
        ], [
            'name.required' => 'Nama ruangan wajib diisi.',
            'name.unique' => 'Nama ruangan sudah ada pada minggu ini.',
        ]);

        $room->update(['name' => trim($validated['name'])]);

        return back()->with('success', 'Nama ruangan berhasil diperbarui.');
    }

    public function destroy(WeeklyDocumentation $weeklyDocumentation, WeeklyDocumentationRoom $room): RedirectResponse
    {
        $this->ensureSchemaReady();
        abort_if(Auth::user()?->role?->name === 'Direktur', 403, 'Direktur hanya memiliki akses pantau pada dokumentasi mingguan.');
        abort_unless($room->weekly_documentation_id === $weeklyDocumentation->getKey(), 404);
        $weeklyDocumentation->load('proyek');
        $this->authorizeProject($weeklyDocumentation->proyek);

        if ($room->photos()->whereNotNull('path')->exists()) {
            return back()->with('error', 'Ruangan yang sudah memiliki foto dokumentasi tidak dapat dihapus.');
        }

        $roomName = $room->name;
        $room->delete();

        return redirect()
            ->route('weekly-documentation.show', $weeklyDocumentation)
            ->with('success', 'Ruangan "'.$roomName.'" berhasil dihapus.');
    }

    private function ensureRoomSlots(WeeklyDocumentation $weekly, WeeklyDocumentationRoom $room): void
    {
        $existing = $room->photos()->get();
        $existingCount = $existing->count();

        if ($existingCount >= 4) {
            return;
        }

        $usedSlots = $existing->pluck('slot_index')->filter()->all();
        $missingSlots = array_values(array_diff([1, 2, 3, 4], $usedSlots));
        $needed = 4 - $existingCount;

        foreach (array_slice($missingSlots, 0, $needed) as $slot) {
            WeeklyDocumentationPhoto::create([
                'weekly_documentation_id' => $weekly->getKey(),
                'weekly_documentation_room_id' => $room->getKey(),
                'slot_index' => $slot,
                'is_mandatory' => true,
            ]);
        }
    }

    private function ensureSchemaReady(): void
    {
        abort_unless(
            Schema::hasTable('weekly_documentations')
                && Schema::hasTable('weekly_documentation_rooms')
                && Schema::hasTable('weekly_documentation_photos'),
            503,
            'Dokumentasi mingguan berbasis ruangan belum tersedia karena schema database belum siap.',
        );
    }

    private function authorizeProject(Proyek $proyek): void
    {
        $role = Auth::user()?->role?->name;
        if (in_array($role, ['Admin', 'Direktur', 'Manager', 'Staff Teknik', 'Staff Administrasi', 'Staf Teknis'], true)) {
            return;
        }

        $assignments = ProjectAssignment::query()
            ->where('project_id', $proyek->getKey())
            ->where('user_id', Auth::id());

        if (Schema::hasColumn('project_assignments', 'status')) {
            $assignments->where('status', 'active');
        }

        abort_unless($assignments->exists(), 403, 'Anda tidak memiliki akses ke dokumentasi proyek ini.');
    }
}
