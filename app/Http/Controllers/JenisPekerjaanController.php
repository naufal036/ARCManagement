<?php

namespace App\Http\Controllers;

use App\Models\JenisPekerjaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JenisPekerjaanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', JenisPekerjaan::class);
        $query = JenisPekerjaan::query()->withCount('proyek');
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('nama_pekerjaan', 'like', '%'.$search.'%')
                    ->orWhere('deskripsi', 'like', '%'.$search.'%');
            });
        }

        if ($request->input('project_filter') === 'with_projects') {
            $query->has('proyek');
        } elseif ($request->input('project_filter') === 'without_projects') {
            $query->doesntHave('proyek');
        }

        return view('jenis-pekerjaan.index', [
            'jenisPekerjaan' => $query->orderBy('nama_pekerjaan')->paginate(10)->withQueryString(),
            'totalJenisPekerjaan' => JenisPekerjaan::count(),
            'jenisDenganProyek' => JenisPekerjaan::has('proyek')->count(),
            'search' => $search,
            'projectFilter' => $request->input('project_filter', 'all'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', JenisPekerjaan::class);
        return view('jenis-pekerjaan.create');
    }

    public function show(JenisPekerjaan $jenisPekerjaan): View
    {
        Gate::authorize('view', $jenisPekerjaan);
        return view('jenis-pekerjaan.show', [
            'jenisPekerjaan' => $jenisPekerjaan,
            'proyek' => $jenisPekerjaan->proyek()
                ->with('klien')
                ->latest()
                ->paginate(8),
            'jumlahProyek' => $jenisPekerjaan->proyek()->count(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', JenisPekerjaan::class);
        $request->merge(['nama_pekerjaan' => trim((string) $request->input('nama_pekerjaan'))]);

        $validated = $request->validate([
            'nama_pekerjaan' => ['required', 'string', 'max:100', Rule::unique('jenis_pekerjaan', 'nama_pekerjaan')],
            'deskripsi' => ['nullable', 'string'],
        ]);

        JenisPekerjaan::create($validated);

        return Redirect::route('jenis-pekerjaan.index')->with('status', 'jenis-pekerjaan-created');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(JenisPekerjaan $jenisPekerjaan): View
    {
        Gate::authorize('update', $jenisPekerjaan);
        return view('jenis-pekerjaan.edit', [
            'jenisPekerjaan' => $jenisPekerjaan,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, JenisPekerjaan $jenisPekerjaan)
    {
        Gate::authorize('update', $jenisPekerjaan);
        $request->merge(['nama_pekerjaan' => trim((string) $request->input('nama_pekerjaan'))]);

        $validated = $request->validate([
            'nama_pekerjaan' => ['required', 'string', 'max:100', Rule::unique('jenis_pekerjaan', 'nama_pekerjaan')->ignore($jenisPekerjaan->getKey())],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $jenisPekerjaan->update($validated);

        return Redirect::route('jenis-pekerjaan.index')->with('status', 'jenis-pekerjaan-updated');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(JenisPekerjaan $jenisPekerjaan)
    {
        Gate::authorize('delete', $jenisPekerjaan);
        if ($jenisPekerjaan->proyek()->exists()) {
            $jenisPekerjaan->update(['is_active' => false]);

            return Redirect::route('jenis-pekerjaan.index')->with('status', 'jenis-pekerjaan-deactivated');
        }

        $jenisPekerjaan->delete();

        return Redirect::route('jenis-pekerjaan.index')->with('status', 'jenis-pekerjaan-deleted');
    }

    public function toggle(JenisPekerjaan $jenisPekerjaan): RedirectResponse
    {
        Gate::authorize('update', $jenisPekerjaan);
        $jenisPekerjaan->update(['is_active' => ! $jenisPekerjaan->is_active]);

        return Redirect::route('jenis-pekerjaan.index')->with('status', 'jenis-pekerjaan-toggled');
    }
}
