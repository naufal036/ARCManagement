<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContractRequest;
use App\Models\Contract;
use App\Models\ProjectAssignment;
use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Contract::class);
        $query = Contract::with('proyek')->latest();
        $assignedProjectIds = null;

        if ($request->user()?->role?->name === 'Pengawas Lapangan') {
            $assignedProjectIds = ProjectAssignment::query()
                ->where('user_id', $request->user()->getKey())
                ->pluck('project_id');
            $query->whereIn('project_id', $assignedProjectIds);
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('contract_number', 'like', '%'.$search.'%')
                    ->orWhere('contract_name', 'like', '%'.$search.'%')
                    ->orWhereHas('proyek', fn ($projectQuery) => $projectQuery->where('nama_proyek', 'like', '%'.$search.'%'));
            });
        }

        $contracts = $query->paginate(10)->withQueryString();
        $contractIds = $contracts->pluck('id')->all();

        // Memanggil Database VIEW `vw_rekap_kontrak_addendum` + Stored Function `fn_hitung_nilai_kontrak_akhir()`
        $rekapPerKontrak = $contractIds === []
            ? collect()
            : DB::table('vw_rekap_kontrak_addendum')
                ->selectRaw('vw_rekap_kontrak_addendum.*, fn_hitung_nilai_kontrak_akhir(contract_id) AS nilai_akhir_fungsi')
                ->whereIn('contract_id', $contractIds)
                ->get()
                ->keyBy('contract_id');

        $ringkasanQuery = DB::table('vw_rekap_kontrak_addendum');
        if ($assignedProjectIds !== null) {
            $ringkasanQuery->whereIn('proyek_id', $assignedProjectIds);
        }

        $ringkasanKontrak = $ringkasanQuery
            ->selectRaw('
                COUNT(*) AS total_kontrak,
                COALESCE(SUM(nilai_kontrak_awal), 0) AS total_awal,
                COALESCE(SUM(total_nilai_tambahan), 0) AS total_addendum,
                COALESCE(SUM(fn_hitung_nilai_kontrak_akhir(contract_id)), 0) AS total_akhir
            ')
            ->first();

        return view('contract.index', [
            'contracts' => $contracts,
            'search' => $search,
            'rekapPerKontrak' => $rekapPerKontrak,
            'ringkasanKontrak' => $ringkasanKontrak,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Contract::class);
        $proyeks = Proyek::orderBy('nama_proyek')->get();

        return view('contract.create', compact('proyeks'));
    }

    public function store(ContractRequest $request)
    {
        Gate::authorize('create', Contract::class);
        $validated = $request->validated();
        $file = $validated['file_kontrak'] ?? null;
        unset($validated['file_kontrak']);

        if ($file !== null) {
            $path = $file->store('contracts', 'local');
            if ($path === false) {
                return back()->withInput()->withErrors(['file_kontrak' => 'File kontrak gagal disimpan.']);
            }

            $validated['file_path'] = $path;
            $validated['file_name'] = $file->getClientOriginalName();
        }

        $contract = Contract::create($validated);

        return redirect()->route('contract.show', $contract)->with('success', 'Kontrak berhasil ditambahkan.');
    }

    public function show(Contract $contract): View
    {
        Gate::authorize('view', $contract);
        $contract->load(['proyek', 'contractAddendums' => fn ($query) => $query->latest('addendum_date')]);

        return view('contract.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        Gate::authorize('update', $contract);
        $proyeks = Proyek::orderBy('nama_proyek')->get();

        return view('contract.edit', compact('contract', 'proyeks'));
    }

    public function update(ContractRequest $request, Contract $contract)
    {
        Gate::authorize('update', $contract);
        $validated = $request->validated();
        $file = $validated['file_kontrak'] ?? null;
        unset($validated['file_kontrak']);

        if ($file !== null) {
            $path = $file->store('contracts', 'local');
            if ($path === false) {
                return back()->withInput()->withErrors(['file_kontrak' => 'File kontrak gagal disimpan.']);
            }

            $oldPath = $contract->file_path;
            $validated['file_path'] = $path;
            $validated['file_name'] = $file->getClientOriginalName();
            $contract->update($validated);

            if ($oldPath !== null && ! Storage::disk('local')->delete($oldPath)) {
                return redirect()->route('contract.show', $contract)
                    ->with('error', 'Kontrak diperbarui, tetapi file lama gagal dihapus.');
            }
        } else {
            $contract->update($validated);
        }

        return redirect()->route('contract.show', $contract)->with('success', 'Kontrak berhasil diperbarui.');
    }

    public function destroy(Contract $contract)
    {
        Gate::authorize('delete', $contract);
        if ($contract->contractAddendums()->exists()) {
            return redirect()->route('contract.show', $contract)
                ->with('error', 'Kontrak tidak dapat dihapus karena masih memiliki addendum.');
        }

        if ($contract->file_path !== null && ! Storage::disk('local')->delete($contract->file_path)) {
            return redirect()->route('contract.show', $contract)
                ->with('error', 'File kontrak gagal dihapus. Kontrak tidak dihapus.');
        }

        $contract->delete();

        return redirect()->route('contract.index')->with('success', 'Kontrak berhasil dihapus.');
    }

    public function download(Contract $contract): StreamedResponse
    {
        Gate::authorize('view', $contract);
        abort_unless(
            $contract->file_path !== null && Storage::disk('local')->exists($contract->file_path),
            404
        );

        return Storage::disk('local')->download(
            $contract->file_path,
            $contract->file_name ?? basename($contract->file_path)
        );
    }
}
