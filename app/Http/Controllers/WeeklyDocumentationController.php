<?php

namespace App\Http\Controllers;

use App\Models\ProjectAssignment;
use App\Models\Proyek;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class WeeklyDocumentationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $weeklyDocumentationAvailable = Schema::hasTable('weekly_documentations')
            && Schema::hasTable('weekly_documentation_photos');
        $photoUploaderAvailable = $weeklyDocumentationAvailable
            && Schema::hasColumn('weekly_documentation_photos', 'uploaded_by');
        $filters = $request->validate([
            'project_id' => ['nullable', 'integer'],
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'week_number' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        if (! $request->filled('project_id')) {
            return redirect()->route('project-selection.index', 'foto-dokumentasi');
        }

        $projects = $this->accessibleProjectQuery()
            ->select(['id', 'nama_proyek', 'kode_proyek', 'tanggal_mulai', 'tanggal_selesai', 'nilai_kontrak', 'waktu_pengerjaan', 'status', 'cover_image_path', 'lokasi', 'klien_id'])
            ->with('klien')
            ->with(['weeklyDocumentations' => fn (HasMany $query) => $query->orderBy('week_number')])
            ->orderBy('nama_proyek')
            ->get();
        $selectedProject = $projects->firstWhere('id', (int) $filters['project_id']);

        if ($selectedProject !== null && $weeklyDocumentationAvailable) {
            $selectedProject->load(['weeklyDocumentations.photos']);
        }

        $accessibleProjectIds = $projects->modelKeys();
        $photoQuery = WeeklyDocumentationPhoto::query()
            ->with(['weeklyDocumentation.proyek'])
            ->whereHas('weeklyDocumentation', function (Builder $query) use ($accessibleProjectIds, $selectedProject): void {
                $query->whereIn('proyek_id', $accessibleProjectIds);
                if ($selectedProject !== null) {
                    $query->where('proyek_id', $selectedProject->getKey());
                }
            })
            ->when($filters['week_number'] ?? null, fn (Builder $query, int $week) => $query->whereHas('weeklyDocumentation', fn (Builder $weeklyQuery) => $weeklyQuery->where('week_number', $week)))
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', $date))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('description', 'like', '%'.$search.'%'))
            ->latest('created_at')
            ->latest('id');

        if ($photoUploaderAvailable) {
            $photoQuery->with('uploader');
        }

        $documentationStats = ['photos' => 0, 'records' => 0, 'projects' => 0, 'latestDate' => null];
        if ($weeklyDocumentationAvailable) {
            $photoScope = WeeklyDocumentationPhoto::query()
                ->whereHas('weeklyDocumentation', fn (Builder $query) => $query->whereIn('proyek_id', $accessibleProjectIds));
            $latestPhotoDate = (clone $photoScope)->latest('created_at')->value('created_at');
            $documentationStats = [
                'photos' => (clone $photoScope)->count(),
                'records' => WeeklyDocumentation::query()->whereIn('proyek_id', $accessibleProjectIds)->count(),
                'projects' => WeeklyDocumentation::query()->whereIn('proyek_id', $accessibleProjectIds)->distinct('proyek_id')->count('proyek_id'),
                'latestDate' => $latestPhotoDate === null ? null : Carbon::parse($latestPhotoDate)->format('d M Y'),
            ];
        }

        return view('weekly-documentation.index', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'weeklyDocumentationAvailable' => $weeklyDocumentationAvailable,
            'documentationPhotos' => $weeklyDocumentationAvailable
                ? $photoQuery->paginate(24, ['*'], 'photo_page')->withQueryString()
                : WeeklyDocumentationPhoto::query()->whereKey(0)->paginate(24, ['*'], 'photo_page'),
            'selectedDate' => $filters['date'] ?? '',
            'selectedDateFrom' => $filters['date_from'] ?? '',
            'selectedDateTo' => $filters['date_to'] ?? '',
            'selectedWeek' => $filters['week_number'] ?? null,
            'search' => $filters['search'] ?? '',
            'photoUploaderAvailable' => $photoUploaderAvailable,
            'documentationStats' => $documentationStats,
        ]);
    }

    public function store(Request $request, Proyek $proyek): RedirectResponse
    {
        abort_unless(
            Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'),
            503,
            'Dokumentasi mingguan belum tersedia karena schema database belum siap.',
        );
        abort_if(Auth::user()?->role?->name === 'Direktur', 403, 'Direktur hanya memiliki akses pantau pada dokumentasi mingguan.');
        $this->authorizeProject($proyek);
        $data = $request->validate(['week_number' => ['required', 'integer', 'min:1', 'max:9999']]);
        $weekly = WeeklyDocumentation::firstOrCreate(
            ['proyek_id' => $proyek->id, 'week_number' => $data['week_number']],
            ['created_by' => Auth::id()],
        );
        if ($weekly->wasRecentlyCreated) {
            $weekly->photos()->createMany(collect(range(1, 4))->map(fn (int $slot): array => [
                'slot_index' => $slot,
                'is_mandatory' => true,
            ])->all());
        }

        return redirect()->route('weekly-documentation.show', $weekly);
    }

    public function show(int $weeklyDocumentation): View
    {
        abort_unless(Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');
        $weekly = WeeklyDocumentation::with('proyek', 'photos')->findOrFail($weeklyDocumentation);
        $this->authorizeProject($weekly->proyek);

        return view('weekly-documentation.show', [
            'weekly' => $weekly,
            'availableWeeklies' => WeeklyDocumentation::with('proyek')
                ->whereIn('proyek_id', $this->accessibleProjectQuery()->select('id'))
                ->orderBy('proyek_id')
                ->orderBy('week_number')
                ->get(),
        ]);
    }

    private function accessibleProjectQuery(): Builder
    {
        $query = Proyek::query();
        if (! in_array(Auth::user()?->role?->name, ['Admin', 'Direktur', 'Manager', 'Staff Teknik', 'Staff Administrasi', 'Staf Teknis'], true)) {
            $assignments = ProjectAssignment::query()->where('user_id', Auth::id());
            if (Schema::hasColumn('project_assignments', 'status')) {
                $assignments->where('status', 'active');
            }
            $query->whereIn('id', $assignments->select('project_id'));
        }

        return $query;
    }

    private function authorizeProject(Proyek $proyek): void
    {
        abort_unless($this->accessibleProjectQuery()->whereKey($proyek->getKey())->exists(), 403, 'Anda tidak memiliki akses ke dokumentasi proyek ini.');
    }
}
