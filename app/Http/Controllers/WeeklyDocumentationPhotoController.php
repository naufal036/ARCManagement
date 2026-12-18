<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use App\Models\WeeklyDocumentationRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class WeeklyDocumentationPhotoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSchemaIsReady();
        $data = $request->validate([
            'weekly_documentation_id' => ['required', 'exists:weekly_documentations,id'],
            'weekly_documentation_room_id' => ['nullable', 'integer', 'exists:weekly_documentation_rooms,id'],
            'images' => ['nullable', 'array', 'min:1', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $files = $request->file('images', []);
        if ($request->hasFile('image')) {
            $files[] = $request->file('image');
        }
        abort_if($files === [], 422, 'Minimal satu foto harus dipilih.');

        $weekly = WeeklyDocumentation::findOrFail($data['weekly_documentation_id']);
        $this->authorizeWeekly($weekly);

        $roomId = $data['weekly_documentation_room_id'] ?? null;
        if (Schema::hasTable('weekly_documentation_rooms')) {
            if ($roomId !== null) {
                $room = WeeklyDocumentationRoom::query()
                    ->where('weekly_documentation_id', $weekly->getKey())
                    ->findOrFail($roomId);
            } else {
                $room = WeeklyDocumentationRoom::firstOrCreate(
                    ['weekly_documentation_id' => $weekly->getKey(), 'name' => 'Dokumentasi Umum'],
                    ['created_by' => Auth::id()],
                );
            }
            $roomId = $room->getKey();
            $existingUploaded = WeeklyDocumentationPhoto::query()
                ->where('weekly_documentation_room_id', $roomId)
                ->whereNotNull('path')
                ->count();
            if ($existingUploaded + count($files) > 4) {
                throw ValidationException::withMessages([
                    'images' => 'Maksimal 4 foto dokumentasi untuk setiap ruangan pada minggu ini.',
                ]);
            }
        }

        $paths = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('weekly-documentation', 'private');
                abort_if($path === false, 500, 'Foto gagal disimpan.');
                $paths[] = $path;
            }

            $photoData = array_map(fn (string $path): array => [
                ...(Schema::hasColumn('weekly_documentation_photos', 'weekly_documentation_room_id') ? ['weekly_documentation_room_id' => $roomId] : []),
                'description' => $data['description'],
                'path' => $path,
                'is_mandatory' => false,
                ...($this->hasUploaderColumn() ? ['uploaded_by' => Auth::id()] : []),
            ], $paths);
            DB::transaction(fn () => $weekly->photos()->createMany($photoData));
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('private')->delete($path);
            }
            throw $exception;
        }

        if (! empty($data['weekly_documentation_room_id'])) {
            return redirect()->route('weekly-documentation.rooms.show', [$weekly, $data['weekly_documentation_room_id']])->with('success', 'Foto dokumentasi berhasil diunggah.');
        }

        return redirect()->route('weekly-documentation.show', $weekly)->with('success', 'Foto tambahan berhasil diunggah.');
    }

    public function update(Request $request, int $weeklyDocumentation): RedirectResponse
    {
        $this->ensureSchemaIsReady();
        $weekly = WeeklyDocumentation::with('photos')->findOrFail($weeklyDocumentation);
        $this->authorizeWeekly($weekly);
        $request->validate([
            'photos' => ['required', 'array'],
            'photos.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photos.*.description' => ['nullable', 'string', 'max:255'],
            'details' => ['nullable', 'array', 'max:4'],
            'details.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'details.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $newPaths = [];
        $oldPaths = [];
        try {
            DB::transaction(function () use ($request, $weekly, &$newPaths, &$oldPaths): void {
                foreach ($weekly->photos as $photo) {
                    if ($request->has("photos.{$photo->id}")) {
                        $photo->description = $request->input("photos.{$photo->id}.description");
                        if ($request->hasFile("photos.{$photo->id}.image")) {
                            $newPath = $request->file("photos.{$photo->id}.image")->store('weekly-documentation', 'private');
                            abort_if($newPath === false, 500, 'Foto gagal disimpan.');
                            $newPaths[] = $newPath;
                            $oldPaths[] = $photo->path;
                            $photo->path = $newPath;
                            if ($this->hasUploaderColumn()) {
                                $photo->uploaded_by = Auth::id();
                            }
                        }
                        $photo->save();
                    }
                }

                foreach ($request->input('details', []) as $key => $detail) {
                    if (! $request->hasFile("details.{$key}.image")) {
                        continue;
                    }
                    $path = $request->file("details.{$key}.image")->store('weekly-documentation', 'private');
                    abort_if($path === false, 500, 'Foto gagal disimpan.');
                    $newPaths[] = $path;
                    $weekly->photos()->create([
                        'description' => $detail['description'] ?? null,
                        'path' => $path,
                        'is_mandatory' => false,
                        ...($this->hasUploaderColumn() ? ['uploaded_by' => Auth::id()] : []),
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('private')->delete($path);
            }
            throw $exception;
        }

        foreach (array_filter($oldPaths) as $oldPath) {
            Storage::disk('private')->delete($oldPath);
        }

        return back()->with('success', 'Dokumentasi mingguan disimpan.');
    }

    public function view(int $photo): Response
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation, true);
        $path = $this->resolvePrivatePath($photo->path);
        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);

        return response()->file(Storage::disk('private')->path($path));
    }

    public function download(int $photo): Response
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation, true);
        $path = $this->resolvePrivatePath($photo->path);
        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->download($path, 'dokumentasi-'.$photo->getKey().'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public function updateSingle(Request $request, int $photo): RedirectResponse
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation);
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'weekly_documentation_id' => ['sometimes', 'integer', 'exists:weekly_documentations,id'],
            'documentation_date' => ['sometimes', 'date'],
        ]);
        $oldPath = $photo->path;
        $newPath = null;
        try {
            if ($request->hasFile('image')) {
                $newPath = $request->file('image')->store('weekly-documentation', 'private');
                abort_if($newPath === false, 500, 'Foto gagal disimpan.');
                $data['path'] = $newPath;
            }
            if (! empty($data['weekly_documentation_id'])) {
                $targetWeekly = WeeklyDocumentation::findOrFail($data['weekly_documentation_id']);
                $this->authorizeWeekly($targetWeekly);
                $data['weekly_documentation_id'] = $targetWeekly->getKey();
            }
            if (! empty($data['documentation_date'])) {
                $photo->created_at = $data['documentation_date'];
            }
            unset($data['documentation_date']);
            $photo->fill($data)->save();
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('private')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath !== null && $oldPath) {
            Storage::disk('private')->delete($oldPath);
        }

        return back()->with('success', 'Foto tambahan diperbarui.');
    }

    public function destroy(int $photo): RedirectResponse
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation);
        $weekly = $photo->weeklyDocumentation;
        $roomId = $photo->weekly_documentation_room_id;
        $path = $photo->path;

        if ($photo->is_mandatory) {
            DB::transaction(function () use ($photo): void {
                $photo->path = null;
                $photo->description = null;
                if ($this->hasUploaderColumn()) {
                    $photo->uploaded_by = null;
                }
                $photo->save();
            });
            if ($path) {
                Storage::disk('private')->delete($path);
            }

            if ($roomId) {
                return redirect()->route('weekly-documentation.rooms.show', [$weekly, $roomId])->with('success', 'Foto slot berhasil dihapus.');
            }

            return redirect()->route('weekly-documentation.show', $weekly)->with('success', 'Foto slot berhasil dihapus.');
        }

        DB::transaction(fn () => $photo->delete());
        if ($path) {
            Storage::disk('private')->delete($path);
        }

        return redirect()->route('weekly-documentation.show', $weekly)->with('success', 'Foto tambahan dihapus.');
    }

    private function authorizeWeekly(WeeklyDocumentation $weekly, bool $readOnly = false): void
    {
        $role = Auth::user()?->role?->name;

        if (! $readOnly && $role === 'Direktur') {
            abort(403, 'Direktur hanya memiliki akses pantau pada foto dokumentasi.');
        }

        $query = Proyek::query()->whereKey($weekly->proyek_id);
        if (! in_array($role, ['Admin', 'Direktur', 'Manager', 'Staff Teknik', 'Staf Teknis', 'Staff Administrasi'], true)) {
            $query->whereHas('projectAssignments', function ($assignmentQuery): void {
                $assignmentQuery->where('user_id', Auth::id());
                if (Schema::hasColumn('project_assignments', 'status')) {
                    $assignmentQuery->where('status', 'active');
                }
            });
        }
        abort_unless(Auth::check() && $query->exists(), 403, 'Anda tidak memiliki akses ke dokumentasi proyek ini.');
    }

    private function findPhoto(int $photo): WeeklyDocumentationPhoto
    {
        $this->ensureSchemaIsReady();

        return WeeklyDocumentationPhoto::with('weeklyDocumentation')->findOrFail($photo);
    }

    private function ensureSchemaIsReady(): void
    {
        abort_unless(Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');
    }

    private function hasUploaderColumn(): bool
    {
        return Schema::hasColumn('weekly_documentation_photos', 'uploaded_by');
    }

    private function resolvePrivatePath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', trim($path));
        $normalized = preg_replace('#^storage/app/(?:private/)?#', '', $normalized) ?? $normalized;
        $normalized = ltrim($normalized, '/');

        if ($normalized === '' || str_contains($normalized, '..') || str_starts_with($normalized, 'public/')) {
            return null;
        }

        return $normalized;
    }
}
