<?php

namespace App\Http\Controllers;

use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class WeeklyDocumentationPhotoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');
        $data = $request->validate([
            'weekly_documentation_id' => ['required', 'exists:weekly_documentations,id'],
            'images' => ['nullable', 'array', 'min:1'],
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
        foreach ($files as $file) {
            $path = $file->store('weekly-documentation', 'private');
            if ($path === false) {
                continue;
            }
            $photoData = [
                'description' => $data['description'],
                'path' => $path,
                'is_mandatory' => false,
            ];
            if (Schema::hasColumn('weekly_documentation_photos', 'uploaded_by')) {
                $photoData['uploaded_by'] = auth()->id();
            }
            $weekly->photos()->create($photoData);
        }

        return redirect()->route('weekly-documentation.show', $weekly)->with('success', 'Foto tambahan berhasil diunggah.');
    }

    public function update(Request $request, int $weeklyDocumentation): RedirectResponse
    {
        abort_unless(Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');
        $weeklyDocumentation = WeeklyDocumentation::with('photos')->findOrFail($weeklyDocumentation);
        $this->authorizeWeekly($weeklyDocumentation);
        $request->validate(['photos' => ['required', 'array'], 'photos.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 'photos.*.description' => ['nullable', 'string', 'max:255'], 'details' => ['nullable', 'array'], 'details.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 'details.*.description' => ['nullable', 'string', 'max:255']]);
        foreach ($weeklyDocumentation->photos as $photo) { $photo->update(['description' => $request->input("photos.{$photo->id}.description")]); if ($request->hasFile("photos.{$photo->id}.image")) { $newPath = $request->file("photos.{$photo->id}.image")->store('weekly-documentation', 'private'); if ($newPath !== false) { $oldPath = $photo->path; $photo->update(['path' => $newPath]); if ($oldPath) { Storage::disk('private')->delete($oldPath); } } } }
        foreach ($request->input('details', []) as $key => $detail) if ($request->hasFile("details.{$key}.image")) $weeklyDocumentation->photos()->create(['description' => $detail['description'] ?? null, 'path' => $request->file("details.{$key}.image")->store('weekly-documentation', 'private'), 'is_mandatory' => false]);
        return back()->with('success', 'Dokumentasi mingguan disimpan.');
    }

    public function view(int $photo): Response
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation);
        abort_if($photo->path === null || ! Storage::disk('private')->exists($photo->path), 404);

        return response()->file(Storage::disk('private')->path($photo->path));
    }

    public function download(int $photo)
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation);
        abort_if($photo->path === null || ! Storage::disk('private')->exists($photo->path), 404);

        return Storage::disk('private')->download($photo->path, 'dokumentasi-'.$photo->getKey().'.'.pathinfo($photo->path, PATHINFO_EXTENSION));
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
        if (! empty($data['weekly_documentation_id'])) {
            $targetWeekly = WeeklyDocumentation::findOrFail($data['weekly_documentation_id']);
            $this->authorizeWeekly($targetWeekly);
            $photo->weekly_documentation_id = $targetWeekly->getKey();
        }
        if (! empty($data['documentation_date'])) {
            $photo->created_at = $data['documentation_date'];
        }
        unset($data['weekly_documentation_id'], $data['documentation_date']);
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('weekly-documentation', 'private');
            if ($newPath !== false) {
                $oldPath = $photo->path;
                $data['path'] = $newPath;
                $photo->fill($data)->save();
                if ($oldPath) {
                    Storage::disk('private')->delete($oldPath);
                }

                return back()->with('success', 'Foto tambahan diperbarui.');
            }
        }
        $photo->fill($data)->save();

        return back()->with('success', 'Foto tambahan diperbarui.');
    }

    public function destroy(int $photo): RedirectResponse
    {
        $photo = $this->findPhoto($photo);
        $this->authorizeWeekly($photo->weeklyDocumentation);
        $weekly = $photo->weeklyDocumentation;
        Storage::disk('private')->delete($photo->path);
        $photo->delete();

        return redirect()->route('weekly-documentation.show', $weekly)->with('success', 'Foto tambahan dihapus.');
    }

    private function authorizeWeekly(WeeklyDocumentation $weekly): void
    {
        abort_unless(auth()->check() && $weekly->exists, 403, 'Anda tidak memiliki akses ke dokumentasi proyek ini.');
    }

    private function findPhoto(int $photo): WeeklyDocumentationPhoto
    {
        abort_unless(Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');

        return WeeklyDocumentationPhoto::findOrFail($photo);
    }
}
