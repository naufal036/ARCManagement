<?php

namespace App\Http\Controllers;

use App\Models\Proyek;
use App\Models\WeeklyDocumentation;
use App\Models\WeeklyDocumentationPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class WeeklyDocumentationController extends Controller
{
    public function index(Request $request): View
    {
        $weeklyDocumentationAvailable = Schema::hasTable('weekly_documentations')
            && Schema::hasTable('weekly_documentation_photos');
        $photoUploaderAvailable = $weeklyDocumentationAvailable && Schema::hasColumn('weekly_documentation_photos', 'uploaded_by');
        $projects = $this->accessibleProjects($weeklyDocumentationAvailable, $photoUploaderAvailable);
        $proyek = $request->filled('project_id')
            ? $projects->firstWhere('id', $request->integer('project_id'))
            : $projects->first();
        $photos = collect();
        $allWeeklies = $weeklyDocumentationAvailable ? $projects->flatMap(fn (Proyek $project): Collection => $project->weeklyDocumentations) : collect();
        $allPhotos = $allWeeklies->flatMap(fn (WeeklyDocumentation $weekly): Collection => $weekly->photos);

        if ($weeklyDocumentationAvailable && $proyek !== null) {
            $weeklyItems = $proyek->weeklyDocumentations
                ->when($request->filled('week_number'), fn ($items) => $items->where('week_number', $request->integer('week_number')));
            $photos = $weeklyItems
                ->flatMap(fn (WeeklyDocumentation $weekly): Collection => $weekly->photos)
                ->when($request->filled('date'), fn ($items) => $items->filter(
                    fn (WeeklyDocumentationPhoto $photo): bool => $photo->created_at?->toDateString() === $request->string('date')->toString()
                ))
                ->when($request->filled('date_from'), fn ($items) => $items->filter(
                    fn (WeeklyDocumentationPhoto $photo): bool => $photo->created_at?->toDateString() >= $request->string('date_from')->toString()
                ))
                ->when($request->filled('date_to'), fn ($items) => $items->filter(
                    fn (WeeklyDocumentationPhoto $photo): bool => $photo->created_at?->toDateString() <= $request->string('date_to')->toString()
                ))
                ->when($request->filled('search'), fn ($items) => $items->filter(
                    fn (WeeklyDocumentationPhoto $photo): bool => str_contains(strtolower((string) $photo->description), strtolower($request->string('search')->toString()))
                ))
                ->sortByDesc('created_at')
                ->values();
        }
        $photoPage = LengthAwarePaginator::resolveCurrentPage('photo_page');
        $documentationPhotos = new LengthAwarePaginator(
            $photos->forPage($photoPage, 24)->values(),
            $photos->count(),
            24,
            $photoPage,
            ['path' => $request->url(), 'pageName' => 'photo_page', 'query' => $request->query()],
        );

        return view('weekly-documentation.index', [
            'projects' => $projects,
            'selectedProject' => $proyek,
            'weeklyDocumentationAvailable' => $weeklyDocumentationAvailable,
            'documentationPhotos' => $documentationPhotos,
            'selectedDate' => $request->string('date')->toString(),
            'selectedDateFrom' => $request->string('date_from')->toString(),
            'selectedDateTo' => $request->string('date_to')->toString(),
            'selectedWeek' => $request->integer('week_number') ?: null,
            'search' => $request->string('search')->toString(),
            'photoUploaderAvailable' => $photoUploaderAvailable,
            'documentationStats' => [
                'photos' => $allPhotos->count(),
                'records' => $allWeeklies->count(),
                'projects' => $allWeeklies->pluck('proyek_id')->filter()->unique()->count(),
                'latestDate' => $allPhotos->max('created_at')?->format('d M Y'),
            ],
        ]);
    }

    public function store(Request $request, Proyek $proyek): RedirectResponse
    {
        abort_unless(
            Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'),
            503,
            'Dokumentasi mingguan belum tersedia karena schema database belum siap.',
        );
        $this->authorizeProject($proyek);
        $data = $request->validate(['week_number' => ['required', 'integer', 'min:1', 'max:9999']]);
        $weekly = WeeklyDocumentation::firstOrCreate(['proyek_id' => $proyek->id, 'week_number' => $data['week_number']], ['created_by' => auth()->id()]);
        if ($weekly->wasRecentlyCreated) {
            $weekly->photos()->createMany(collect(range(1, 4))->map(fn (int $slot): array => ['slot_index' => $slot, 'is_mandatory' => true])->all());
        }

        return redirect()->route('weekly-documentation.show', $weekly);
    }
    public function show(int $weeklyDocumentation): View
    {
        abort_unless(Schema::hasTable('weekly_documentations') && Schema::hasTable('weekly_documentation_photos'), 503, 'Dokumentasi mingguan belum tersedia karena schema database belum siap.');
        $weekly = WeeklyDocumentation::with('proyek', 'photos')->findOrFail($weeklyDocumentation);
        abort_unless($this->canAccess($weekly->proyek), 403);

        return view('weekly-documentation.show', [
            'weekly' => $weekly,
            'availableWeeklies' => WeeklyDocumentation::with('proyek')->orderBy('proyek_id')->orderBy('week_number')->get(),
        ]);
    }

    private function accessibleProjects(bool $weeklyDocumentationAvailable, bool $photoUploaderAvailable): Collection
    {
        $query = Proyek::query()
            ->orderBy('nama_proyek');

        if ($weeklyDocumentationAvailable) {
            $relations = ['weeklyDocumentations.creator', 'weeklyDocumentations.photos.weeklyDocumentation'];
            if ($photoUploaderAvailable) {
                $relations[] = 'weeklyDocumentations.photos.uploader';
            }
            $query->with($relations);
        }

        return $query->get();
    }

    private function authorizeProject(Proyek $proyek): void { abort_unless($this->canAccess($proyek), 403, 'Anda tidak memiliki akses ke dokumentasi proyek ini.'); }
    private function canAccess(?Proyek $proyek): bool { return auth()->check() && $proyek !== null; }
}
