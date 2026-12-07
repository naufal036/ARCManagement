<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DokumenProyek;
use App\Models\KategoriDokumen;
use App\Models\Proyek;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KategoriDokumenController extends Controller
{
    private const TEMPLATE_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'dwg', 'dxf', 'png', 'jpg', 'jpeg', 'zip', 'rar', 'skp', 'ifc'];

    public function index(): View
    {
        Gate::authorize('viewAny', KategoriDokumen::class);

        $categoryQuery = KategoriDokumen::query()->withCount('dokumenProyek');
        if (Schema::hasColumn('kategori_dokumen', 'parent_id')) {
            $categoryQuery->with('parent')->withCount('children');
        }
        if (Schema::hasColumn('dokumen_proyek', 'status_verifikasi')) {
            $categoryQuery->withCount([
                'dokumenProyek as approved_documents_count' => fn (Builder $query) => $query->where('status_verifikasi', 'approved'),
                'dokumenProyek as pending_documents_count' => fn (Builder $query) => $query->where('status_verifikasi', 'pending_review'),
                'dokumenProyek as rejected_documents_count' => fn (Builder $query) => $query->whereIn('status_verifikasi', ['rejected', 'revision_required']),
            ]);
        }

        return view('kategori-dokumen.index', [
            'hierarchyAvailable' => Schema::hasColumn('kategori_dokumen', 'parent_id'),
            'categoryCodeAvailable' => Schema::hasColumn('kategori_dokumen', 'kode_kategori'),
            'kategoriDokumen' => $categoryQuery
                ->orderBy('nama_kategori')
                ->paginate(12),
            'projectBreakdown' => DokumenProyek::query()
                ->join('proyek', 'proyek.id', '=', 'dokumen_proyek.proyek_id')
                ->select('dokumen_proyek.kategori_dokumen_id', 'proyek.nama_proyek')
                ->selectRaw('COUNT(dokumen_proyek.id) AS documents_count')
                ->groupBy('dokumen_proyek.kategori_dokumen_id', 'proyek.nama_proyek')
                ->get()
                ->groupBy('kategori_dokumen_id'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', KategoriDokumen::class);

        return view('kategori-dokumen.create', [
            'parents' => $this->editableParents(),
            'suggestedTypes' => config('planning_documents.suggested_types', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', KategoriDokumen::class);

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_dokumen,nama_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'parent_id' => [Rule::when(Schema::hasColumn('kategori_dokumen', 'parent_id'), ['nullable', 'integer', 'exists:kategori_dokumen,id'])],
            'status' => [Rule::when(Schema::hasColumn('kategori_dokumen', 'status'), ['sometimes', Rule::in(['active', 'inactive'])])],
        ]);

        $category = DB::transaction(function () use ($validated): KategoriDokumen {
            $category = KategoriDokumen::create($validated);
            ActivityLog::record(
                'category_created',
                'Kategori dokumen dibuat.',
                $category,
                properties: ['after' => $category->only(['kode_kategori', 'parent_id', 'nama_kategori', 'deskripsi', 'status'])]
            );

            return $category;
        });

        return redirect()->route('kategori-dokumen.index')->with('success', 'Kategori dokumen berhasil dibuat.');
    }

    public function edit(KategoriDokumen $kategoriDokumen): View
    {
        Gate::authorize('update', $kategoriDokumen);

        return view('kategori-dokumen.edit', [
            'kategoriDokumen' => $kategoriDokumen,
            'parents' => $this->editableParents($kategoriDokumen),
            'templateAvailable' => Schema::hasColumn('kategori_dokumen', 'template_path'),
            'suggestedTypes' => config('planning_documents.suggested_types', []),
        ]);
    }

    public function update(Request $request, KategoriDokumen $kategoriDokumen): RedirectResponse
    {
        Gate::authorize('update', $kategoriDokumen);

        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori_dokumen', 'nama_kategori')->ignore($kategoriDokumen->getKey())],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'parent_id' => [Rule::when(Schema::hasColumn('kategori_dokumen', 'parent_id'), ['sometimes', 'nullable', 'integer', 'exists:kategori_dokumen,id'])],
            'status' => [Rule::when(Schema::hasColumn('kategori_dokumen', 'status'), ['sometimes', Rule::in(['active', 'inactive'])])],
        ]);

        $parentId = Schema::hasColumn('kategori_dokumen', 'parent_id') && isset($validated['parent_id'])
            ? (int) $validated['parent_id']
            : null;
        $this->ensureParentIsNotDescendant($kategoriDokumen, $parentId);

        DB::transaction(function () use ($kategoriDokumen, $validated): void {
            $before = $kategoriDokumen->only(['kode_kategori', 'parent_id', 'nama_kategori', 'deskripsi', 'status']);
            $kategoriDokumen->update($validated);

            ActivityLog::record(
                'category_updated',
                'Metadata kategori dokumen diperbarui.',
                $kategoriDokumen,
                properties: ['before' => $before, 'after' => $kategoriDokumen->fresh()->only(['kode_kategori', 'parent_id', 'nama_kategori', 'deskripsi', 'status'])]
            );
        });

        return redirect()->route('kategori-dokumen.index')->with('success', 'Kategori dokumen berhasil diperbarui.');
    }

    public function destroy(KategoriDokumen $kategoriDokumen): RedirectResponse
    {
        Gate::authorize('delete', $kategoriDokumen);

        if ($kategoriDokumen->dokumenProyek()->exists() || $kategoriDokumen->children()->exists()) {
            return redirect()->route('kategori-dokumen.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan atau memiliki subkategori.');
        }

        $templatePath = $kategoriDokumen->template_path;
        DB::transaction(function () use ($kategoriDokumen): void {
            ActivityLog::record(
                'category_deleted',
                'Kategori dokumen dihapus.',
                $kategoriDokumen,
                properties: ['before' => $kategoriDokumen->only(['kode_kategori', 'parent_id', 'nama_kategori', 'deskripsi', 'status'])]
            );
            $kategoriDokumen->delete();
        });

        if ($templatePath && $this->isSafeTemplatePath($templatePath, $kategoriDokumen->getKey())) {
            Storage::disk('local')->delete($templatePath);
        }

        return redirect()->route('kategori-dokumen.index')->with('success', 'Kategori dokumen berhasil dihapus.');
    }

    public function uploadTemplate(Request $request, KategoriDokumen $kategoriDokumen): RedirectResponse
    {
        Gate::authorize('update', $kategoriDokumen);
        $this->ensureTemplateFieldsAvailable();
        $validated = $request->validate([
            'template' => ['required', 'file', 'max:51200'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['template'];
        $extension = strtolower($file->getClientOriginalExtension());
        abort_unless(in_array($extension, self::TEMPLATE_EXTENSIONS, true), 422, 'Ekstensi template tidak didukung.');
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $allowedMimeTypes = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'dwg' => ['application/acad', 'application/octet-stream', 'application/x-dwg', 'image/vnd.dwg'],
            'dxf' => ['application/dxf', 'application/octet-stream', 'image/vnd.dxf', 'text/plain'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
            'skp' => ['application/octet-stream', 'application/vnd.sketchup.skp'],
            'ifc' => ['application/ifc', 'application/octet-stream', 'text/plain'],
        ];
        abort_unless(in_array($mimeType, $allowedMimeTypes[$extension], true), 422, 'MIME type template tidak sesuai dengan ekstensi file.');
        $filePrefix = file_get_contents($file->getRealPath(), false, null, 0, 16) ?: '';
        abort_if(str_starts_with($filePrefix, 'MZ') || str_starts_with($filePrefix, "\x7FELF") || str_starts_with($filePrefix, '#!'), 422, 'File executable tidak diizinkan sebagai template.');

        $oldPath = $kategoriDokumen->template_path;
        $fileName = Str::uuid().'.'.$extension;
        $path = $file->storeAs('document-templates/'.$kategoriDokumen->getKey(), $fileName, 'local');
        if ($path === false) {
            abort(500, 'Template gagal disimpan ke penyimpanan privat.');
        }

        try {
            DB::transaction(function () use ($kategoriDokumen, $file, $path, $request): void {
                $category = KategoriDokumen::query()->whereKey($kategoriDokumen->getKey())->lockForUpdate()->firstOrFail();
                Gate::authorize('update', $category);
                $category->forceFill([
                    'template_path' => $path,
                    'template_name' => Str::substr(basename($file->getClientOriginalName()), 0, 255),
                    'template_mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'template_size' => (int) $file->getSize(),
                ])->save();
                ActivityLog::record(
                    'document_template_uploaded',
                    'Template master dokumen diperbarui.',
                    $category,
                    $request->user()->getKey(),
                    ['template_name' => $category->template_name]
                );
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($oldPath && $this->isSafeTemplatePath($oldPath, $kategoriDokumen->getKey())) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Template berhasil diperbarui.');
    }

    public function deleteTemplate(KategoriDokumen $kategoriDokumen): RedirectResponse
    {
        Gate::authorize('update', $kategoriDokumen);
        $this->ensureTemplateFieldsAvailable();
        $oldPath = $kategoriDokumen->template_path;

        DB::transaction(function () use ($kategoriDokumen): void {
            $category = KategoriDokumen::query()->whereKey($kategoriDokumen->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $category);
            $category->forceFill([
                'template_path' => null,
                'template_name' => null,
                'template_mime' => null,
                'template_size' => null,
            ])->save();
        });

        if ($oldPath && $this->isSafeTemplatePath($oldPath, $kategoriDokumen->getKey())) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Template berhasil dihapus.');
    }

    public function viewTemplate(Proyek $proyek, KategoriDokumen $kategoriDokumen): BinaryFileResponse
    {
        Gate::authorize('view', $proyek);
        $this->ensureTemplateFieldsAvailable();
        abort_unless($kategoriDokumen->template_path && $this->isSafeTemplatePath($kategoriDokumen->template_path, $kategoriDokumen->getKey()), 404);
        abort_unless(in_array($kategoriDokumen->template_mime, ['application/pdf', 'image/png', 'image/jpeg'], true), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($kategoriDokumen->template_path), 404);

        return response()->file($disk->path($kategoriDokumen->template_path), [
            'Content-Type' => $kategoriDokumen->template_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="'.preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($kategoriDokumen->template_name)).'"',
        ]);
    }

    public function downloadTemplate(Proyek $proyek, KategoriDokumen $kategoriDokumen): StreamedResponse
    {
        Gate::authorize('view', $proyek);
        $this->ensureTemplateFieldsAvailable();
        abort_unless($kategoriDokumen->template_path && $this->isSafeTemplatePath($kategoriDokumen->template_path, $kategoriDokumen->getKey()), 404);
        abort_unless(Storage::disk('local')->exists($kategoriDokumen->template_path), 404);

        return Storage::disk('local')->download(
            $kategoriDokumen->template_path,
            preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($kategoriDokumen->template_name)) ?: 'template',
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function ensureTemplateFieldsAvailable(): void
    {
        abort_unless(Schema::hasColumn('kategori_dokumen', 'template_path'), 503, 'Fitur template belum aktif. Terapkan migration template dokumen terlebih dahulu.');
    }

    private function isSafeTemplatePath(string $path, int $categoryId): bool
    {
        return preg_match('/^document-templates\/'.$categoryId.'\/[A-Fa-f0-9-]+\.[A-Za-z0-9]{1,10}$/D', $path) === 1;
    }

    /**
     * @return Collection<int, KategoriDokumen>
     */
    private function editableParents(?KategoriDokumen $category = null): Collection
    {
        if (! Schema::hasColumn('kategori_dokumen', 'parent_id')) {
            return KategoriDokumen::query()->orderBy('nama_kategori')->get();
        }

        $excludedIds = $category === null
            ? []
            : [$category->getKey(), ...$this->descendantIds($category)];

        return KategoriDokumen::query()
            ->whereNotIn('id', $excludedIds)
            ->orderBy('nama_kategori')
            ->get();
    }

    private function ensureParentIsNotDescendant(KategoriDokumen $category, ?int $parentId): void
    {
        if (! Schema::hasColumn('kategori_dokumen', 'parent_id')) {
            return;
        }
        if ($parentId !== null && (
            $parentId === $category->getKey()
            || in_array($parentId, $this->descendantIds($category), true)
        )) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori induk tidak boleh merupakan subkategori dari kategori ini.',
            ]);
        }
    }

    /**
     * @return array<int>
     */
    private function descendantIds(KategoriDokumen $category): array
    {
        $childrenByParent = KategoriDokumen::query()
            ->whereNotNull('parent_id')
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');
        $descendantIds = [];
        $pendingIds = [$category->getKey()];

        while ($pendingIds !== []) {
            $nextIds = [];

            foreach ($pendingIds as $parentId) {
                foreach ($childrenByParent->get($parentId, collect()) as $child) {
                    if (! in_array($child->id, $descendantIds, true)) {
                        $descendantIds[] = $child->id;
                        $nextIds[] = $child->id;
                    }
                }
            }

            $pendingIds = $nextIds;
        }

        return $descendantIds;
    }
}
