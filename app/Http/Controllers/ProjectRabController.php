<?php

namespace App\Http\Controllers;

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\Rab;
use App\Models\RabItem;
use App\Models\RabWorkflowHistory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectRabController extends Controller
{
    private const MENU_KEYS = ['menu_1', 'menu_2', 'menu_3', 'menu_4'];

    public function show(Proyek $proyek): View
    {
        Gate::authorize('view', $proyek);
        $proyek->load(['klien', 'jenisPekerjaan', 'contracts']);
        $schemaAvailable = Schema::hasTable('rabs') && Schema::hasTable('rab_items');
        $rab = $schemaAvailable ? $proyek->rab()->with(['items', 'pengaju', 'validator', 'pengubah', 'recipient', 'workflowHistory.actor', 'workflowHistory.recipient'])->first() : null;
        $role = request()->user()?->role?->name;
        $canManage = Gate::forUser(request()->user())->allows('manageRab', $proyek);
        $canValidate = Gate::forUser(request()->user())->allows('validateRab', $proyek);

        return view('project-rab.show', [
            'proyek' => $proyek,
            'rab' => $rab,
            'schemaAvailable' => $schemaAvailable,
            'canManage' => $canManage,
            'canValidate' => $canValidate,
            'projects' => $this->accessibleProjects($role),
            'menuKeys' => self::MENU_KEYS,
            'itemsByMenu' => $rab?->items->groupBy('menu_key') ?? collect(),
            'validationRecipients' => User::query()->with('role')->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis']))->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Proyek $proyek): RedirectResponse
    {
        Gate::authorize('manageRab', $proyek);
        $this->ensureSchemaAvailable();

        $validated = $request->validate([
            'items' => ['sometimes', 'array', 'max:1000'],
            'items.*.id' => ['nullable', 'integer', 'distinct'],
            'items.*.menu_key' => ['required', Rule::in(self::MENU_KEYS)],
            'items.*.uraian_pekerjaan' => ['required', 'string', 'max:500'],
            'items.*.nominal_biaya' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999999.99'],
            'items.*.urutan' => ['required', 'integer', 'min:0'],
            'deleted_ids' => ['sometimes', 'array', 'max:1000'],
            'deleted_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $items = $validated['items'] ?? [];
        $deletedIds = array_map('intval', $validated['deleted_ids'] ?? []);
        $submittedIds = collect($items)->pluck('id')->filter()->map(fn ($id): int => (int) $id);

        if ($submittedIds->intersect($deletedIds)->isNotEmpty()) {
            throw ValidationException::withMessages(['items' => 'Baris RAB tidak dapat diperbarui dan dihapus secara bersamaan.']);
        }

        DB::transaction(function () use ($proyek, $request, $items, $deletedIds): void {
            $lockedProject = Proyek::query()->whereKey($proyek->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('manageRab', $lockedProject);
            $rab = Rab::query()->firstOrCreate(
                ['proyek_id' => $lockedProject->getKey()],
                ['created_by' => $request->user()->getKey(), 'updated_by' => $request->user()->getKey()]
            );
            $rab = Rab::query()->whereKey($rab->getKey())->lockForUpdate()->firstOrFail();

            $targetIds = collect($items)->pluck('id')->merge($deletedIds)->filter()->map(fn ($id): int => (int) $id)->unique();
            $ownedItems = RabItem::query()->where('rab_id', $rab->getKey())->whereIn('id', $targetIds)->get()->keyBy('id');
            if ($ownedItems->count() !== $targetIds->count()) {
                abort(404, 'Baris RAB tidak ditemukan pada proyek ini.');
            }

            foreach ($items as $itemData) {
                $item = isset($itemData['id']) ? $ownedItems->get((int) $itemData['id']) : new RabItem;
                $attributes = [
                    'menu_key' => $itemData['menu_key'],
                    'uraian_pekerjaan' => trim($itemData['uraian_pekerjaan']),
                    'nominal_biaya' => $itemData['nominal_biaya'],
                    'urutan' => (int) $itemData['urutan'],
                    'updated_by' => $request->user()->getKey(),
                ];

                if (! $item->exists) {
                    $attributes['created_by'] = $request->user()->getKey();
                }

                $rab->items()->save($item->fill($attributes));
            }

            if ($deletedIds !== []) {
                $rab->items()->whereIn('id', $deletedIds)->delete();
            }

            // Editing is an operational action for authorized roles. Keep the existing
            // workflow state and history intact; validation/submission remains explicit.
            $rab->forceFill(['updated_by' => $request->user()->getKey()])->save();
        });

        return back()->with('success', 'RAB proyek berhasil disimpan.');
    }

    public function submit(Request $request, Proyek $proyek): RedirectResponse
    {
        Gate::authorize('submitRab', $proyek);
        $this->ensureSchemaAvailable();

        $validated = $request->validate([
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        if (! empty($validated['recipient_id'])) {
            abort_unless(User::query()->whereKey($validated['recipient_id'])->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis']))->exists(), 422, 'Penerima tidak berwenang memvalidasi RAB.');
        }

        DB::transaction(function () use ($request, $proyek, $validated): void {
            $rab = Rab::query()->where('proyek_id', $proyek->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($rab->items()->exists(), 422, 'Tambahkan minimal satu uraian pekerjaan sebelum mengajukan RAB.');
            abort_if($rab->status_pengajuan === 'submitted'
                && ! in_array($rab->status_validasi, ['revision_required', 'rejected'], true),
                409,
                'RAB sudah diajukan dan sedang menunggu keputusan.');

            $rab->forceFill([
                'status_pengajuan' => 'submitted',
                'status_validasi' => 'pending',
                'catatan_validasi' => null,
                'submitted_by' => $request->user()->getKey(),
                'recipient_id' => $validated['recipient_id'] ?? null,
                'submitted_at' => now(),
                'validated_by' => null,
                'validated_at' => null,
                'updated_by' => $request->user()->getKey(),
            ])->save();
            if (Schema::hasTable('rab_workflow_histories')) {
                RabWorkflowHistory::create(['rab_id' => $rab->getKey(), 'actor_id' => $request->user()->getKey(), 'recipient_id' => $validated['recipient_id'] ?? null, 'status' => 'submitted']);
            }
        });

        return back()->with('success', 'RAB berhasil diajukan untuk validasi.');
    }

    public function validateRab(Request $request, Proyek $proyek): RedirectResponse
    {
        Gate::authorize('validateRab', $proyek);
        $this->ensureSchemaAvailable();
        $validated = $request->validate([
            'status_validasi' => ['required', Rule::in(['approved', 'revision_required', 'rejected'])],
            'catatan_validasi' => ['nullable', 'string', 'max:5000', 'required_if:status_validasi,revision_required,rejected'],
        ]);

        DB::transaction(function () use ($request, $proyek, $validated): void {
            $rab = Rab::query()->where('proyek_id', $proyek->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($rab->status_pengajuan === 'submitted', 409, 'RAB harus diajukan sebelum divalidasi.');
            Gate::authorize('validateRab', $proyek);

            $rab->forceFill([
                'status_validasi' => $validated['status_validasi'],
                'catatan_validasi' => $validated['catatan_validasi'] ?? null,
                'validated_by' => $request->user()->getKey(),
                'validated_at' => now(),
                'updated_by' => $request->user()->getKey(),
            ])->save();
            if (Schema::hasTable('rab_workflow_histories')) {
                RabWorkflowHistory::create(['rab_id' => $rab->getKey(), 'actor_id' => $request->user()->getKey(), 'recipient_id' => $rab->recipient_id, 'status' => $validated['status_validasi'], 'note' => $validated['catatan_validasi'] ?? null]);
            }
        });

        return back()->with('success', 'Status validasi RAB berhasil diperbarui.');
    }

    private function accessibleProjects(?string $role)
    {
        return Proyek::query()
            ->with(['klien', 'jenisPekerjaan'])
            ->when(
                ! in_array($role, ['Admin', 'Direktur', 'Staff Administrasi', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Manager'], true),
                fn ($query) => $query->whereIn('id', ProjectAssignment::query()
                    ->where('user_id', request()->user()->getKey())
                    ->select('project_id'))
            )
            ->orderBy('nama_proyek')
            ->get();
    }

    private function ensureSchemaAvailable(): void
    {
        abort_unless(Schema::hasTable('rabs') && Schema::hasTable('rab_items'), 503, 'Modul RAB belum aktif. Terapkan migration RAB terlebih dahulu.');
    }
}
