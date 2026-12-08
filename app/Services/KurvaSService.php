<?php

namespace App\Services;

use App\Models\KurvaSWeeklyEntry;
use App\Models\Proyek;
use App\Models\Rab;
use App\Models\RabItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class KurvaSService
{
    private const MENU_KEYS = ['menu_1', 'menu_2', 'menu_3', 'menu_4'];

    /** @return array<string, mixed> */
    public function forProject(Proyek $project): array
    {
        $schemaAvailable = $this->schemaAvailable();
        $rab = $schemaAvailable
            ? Rab::query()
                ->where('proyek_id', $project->getKey())
                ->with(['items.children', 'items.weeklyEntries.user'])
                ->first()
            : null;
        $items = $rab?->items ?? new EloquentCollection;
        $leafItems = $items->filter(fn (RabItem $item): bool => ! $item->is_category)->values();
        $totalCost = $leafItems->sum(fn (RabItem $item): float => (float) $item->nominal_biaya);
        $weightsAvailable = $leafItems->isNotEmpty()
            && $totalCost > 0
            && $leafItems->every(fn (RabItem $item): bool => (float) $item->nominal_biaya > 0);
        $weekCount = $this->weekCount($project);
        $currentWeek = $this->currentWeek($project, $weekCount);
        $itemEntries = [];

        foreach ($leafItems as $item) {
            $itemEntries[$item->getKey()] = $item->weeklyEntries->keyBy('week_number');
        }

        $weekly = [];
        $plannedCumulative = 0.0;
        $actualCumulative = 0.0;
        $hasEntriesByWeek = [];
        $weeks = [];

        for ($number = 1; $number <= $weekCount; $number++) {
            $plannedWeekly = 0.0;
            $actualWeekly = 0.0;
            $hasEntries = false;
            $latestEntry = null;

            foreach ($leafItems as $item) {
                $cost = (float) $item->nominal_biaya;
                $entry = $itemEntries[$item->getKey()][$number] ?? null;
                $plannedRate = (float) ($entry?->planned_percentage ?? 0);
                $actualRate = (float) ($entry?->actual_percentage ?? 0);
                if ($entry !== null && ($entry->planned_percentage !== null || $entry->actual_percentage !== null || $entry->note !== null)) {
                    $hasEntries = true;
                }
                if ($entry !== null && ($latestEntry === null || $entry->updated_at?->greaterThan($latestEntry->updated_at))) {
                    $latestEntry = $entry;
                }

                if ($totalCost > 0) {
                    $weight = $cost / $totalCost;
                    $plannedWeekly += $weight * $plannedRate;
                    $actualWeekly += $weight * $actualRate;
                }
            }

            $plannedCumulative += $plannedWeekly;
            $actualCumulative += $actualWeekly;
            $period = $this->periodForWeek($project, $number);
            $weekly[] = [
                'number' => $number,
                'label' => 'M'.$number,
                'start' => $period['start'],
                'end' => $period['end'],
                'planned' => $plannedWeekly,
                'plannedCumulative' => $plannedCumulative,
                'actual' => $actualWeekly,
                'actualCumulative' => $actualCumulative,
                'deviation' => $actualCumulative - $plannedCumulative,
                'hasEntries' => $hasEntries,
                'enteredAt' => $latestEntry?->updated_at,
                'enteredBy' => $latestEntry?->user?->name,
            ];
            $hasEntriesByWeek[$number] = $hasEntries;
        }

        $rows = [];
        foreach (self::MENU_KEYS as $index => $menuKey) {
            $menuItems = $items->where('menu_key', $menuKey)->whereNull('parent_item_id')->values();
            if ($menuItems->isEmpty()) {
                continue;
            }

            $menuLeaves = $this->leafDescendants($menuItems);
            $rows[] = $this->aggregateRow(
                'group',
                'Kelompok Pekerjaan '.($index + 1),
                $menuLeaves,
                $itemEntries,
                $totalCost,
                $weekCount,
            );

            foreach ($menuItems as $item) {
                if ($item->is_category) {
                    $children = $item->children->filter(fn (RabItem $child): bool => ! $child->is_category)->values();
                    $rows[] = $this->aggregateRow(
                        'category',
                        $item->uraian_pekerjaan,
                        $children,
                        $itemEntries,
                        $totalCost,
                        $weekCount,
                        $item,
                    );
                    foreach ($children as $child) {
                        $rows[] = $this->aggregateRow(
                            'item',
                            $child->uraian_pekerjaan,
                            collect([$child]),
                            $itemEntries,
                            $totalCost,
                            $weekCount,
                            $child,
                        );
                    }

                    continue;
                }

                $rows[] = $this->aggregateRow(
                    'item',
                    $item->uraian_pekerjaan,
                    collect([$item]),
                    $itemEntries,
                    $totalCost,
                    $weekCount,
                    $item,
                );
            }
        }

        return [
            'schemaAvailable' => $schemaAvailable,
            'rab' => $rab,
            'items' => $items,
            'leafItems' => $leafItems,
            'rows' => $rows,
            'itemEntries' => $itemEntries,
            'weeks' => $weekly,
            'labels' => array_map(fn (array $week): string => $week['label'], $weekly),
            'plannedWeekly' => array_map(fn (array $week): float => $week['planned'], $weekly),
            'plannedCumulative' => array_map(fn (array $week): float => $week['plannedCumulative'], $weekly),
            'actualWeekly' => array_map(fn (array $week): float => $week['actual'], $weekly),
            'actualCumulative' => array_map(fn (array $week): float => $week['actualCumulative'], $weekly),
            'deviation' => array_map(fn (array $week): float => $week['deviation'], $weekly),
            'hasEntriesByWeek' => $hasEntriesByWeek,
            'hasWorkItems' => $leafItems->isNotEmpty(),
            'weightsAvailable' => $weightsAvailable,
            'totalCost' => $totalCost,
            'totalWeeks' => $weekCount,
            'currentWeek' => $currentWeek,
            'plannedProgress' => $currentWeek > 0 ? ($weekly[$currentWeek - 1]['plannedCumulative'] ?? 0.0) : null,
            'actualProgress' => $currentWeek > 0 ? ($weekly[$currentWeek - 1]['actualCumulative'] ?? 0.0) : 0.0,
            'currentDeviation' => $currentWeek > 0 ? ($weekly[$currentWeek - 1]['deviation'] ?? 0.0) : null,
        ];
    }

    public function hasWorkItems(Proyek $project): bool
    {
        if (! $this->schemaAvailable()) {
            return false;
        }

        return RabItem::query()
            ->whereHas('rab', fn ($query) => $query->where('proyek_id', $project->getKey()))
            ->where('is_category', false)
            ->exists();
    }

    public function schemaAvailable(): bool
    {
        return Schema::hasTable('rabs')
            && Schema::hasTable('rab_items')
            && Schema::hasTable('kurva_s_weekly_entries');
    }

    public function weekCount(Proyek $project): int
    {
        if ($project->tanggal_mulai === null) {
            return 0;
        }

        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = $project->tanggal_selesai !== null
            ? CarbonImmutable::parse($project->tanggal_selesai)->startOfDay()
            : CarbonImmutable::today();
        if ($end->lessThan($start)) {
            return 0;
        }

        $firstWeekEnd = $this->firstWeekEnd($start);
        if ($end->lessThanOrEqualTo($firstWeekEnd)) {
            return 1;
        }

        $secondWeekStart = $firstWeekEnd->addDay();
        $remainingDays = (int) $secondWeekStart->diffInDays($end) + 1;

        $scheduledWeeks = 1 + intdiv($remainingDays + 6, 7);
        $storedWeeks = (int) KurvaSWeeklyEntry::query()
            ->where('proyek_id', $project->getKey())
            ->max('week_number');

        return max($scheduledWeeks, $storedWeeks);
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable} */
    public function periodForWeek(Proyek $project, int $number): array
    {
        $projectStart = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $start = $number <= 1
            ? $projectStart
            : $this->firstWeekEnd($projectStart)->addDay()->addWeeks($number - 2);
        $end = $number <= 1 ? $this->firstWeekEnd($projectStart) : $start->addDays(6);
        $projectEnd = $project->tanggal_selesai
            ? CarbonImmutable::parse($project->tanggal_selesai)->startOfDay()
            : null;
        if ($projectEnd !== null && $end->greaterThan($projectEnd)) {
            $end = $projectEnd;
        }

        return ['start' => $start, 'end' => $end];
    }

    private function currentWeek(Proyek $project, int $totalWeeks): int
    {
        if ($totalWeeks === 0 || $project->tanggal_mulai === null) {
            return 0;
        }

        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $today = CarbonImmutable::today();
        if ($today->lessThan($start)) {
            return 0;
        }

        $firstWeekEnd = $this->firstWeekEnd($start);
        if ($today->lessThanOrEqualTo($firstWeekEnd)) {
            return 1;
        }

        $secondWeekStart = $firstWeekEnd->addDay();
        $daysSinceSecondWeek = (int) $secondWeekStart->diffInDays($today);

        return min($totalWeeks, intdiv($daysSinceSecondWeek, 7) + 2);
    }

    private function firstWeekEnd(CarbonImmutable $start): CarbonImmutable
    {
        $daysUntilSunday = (7 - $start->dayOfWeek) % 7;

        return $start->addDays($daysUntilSunday);
    }

    /**
     * @param  Collection<int, RabItem>  $items
     * @return Collection<int, RabItem>
     */
    private function leafDescendants(Collection $items): Collection
    {
        return $items->flatMap(function (RabItem $item): Collection {
            return $item->is_category
                ? $item->children->filter(fn (RabItem $child): bool => ! $child->is_category)
                : collect([$item]);
        })->values();
    }

    /**
     * @param  Collection<int, RabItem>  $leafItems
     * @param  array<int, Collection<int, KurvaSWeeklyEntry>>  $itemEntries
     * @return array<string, mixed>
     */
    private function aggregateRow(
        string $type,
        string $label,
        Collection $leafItems,
        array $itemEntries,
        float $projectTotal,
        int $weekCount,
        ?RabItem $item = null,
    ): array {
        $totalCost = $leafItems->sum(fn (RabItem $leaf): float => (float) $leaf->nominal_biaya);
        $weeklyValues = [];

        for ($week = 1; $week <= $weekCount; $week++) {
            $planned = 0.0;
            $actual = 0.0;
            $note = null;
            $latestEntry = null;

            foreach ($leafItems as $leaf) {
                $entry = $itemEntries[$leaf->getKey()][$week] ?? null;
                $cost = (float) $leaf->nominal_biaya;
                if ($totalCost > 0) {
                    $weight = $cost / $totalCost;
                    $planned += $weight * (float) ($entry?->planned_percentage ?? 0);
                    $actual += $weight * (float) ($entry?->actual_percentage ?? 0);
                }
                if ($entry !== null && ($latestEntry === null || $entry->updated_at?->greaterThan($latestEntry->updated_at))) {
                    $latestEntry = $entry;
                    $note = $entry->note;
                }
            }

            $weeklyValues[$week] = [
                'planned' => $planned,
                'actual' => $actual,
                'note' => $note,
                'enteredAt' => $latestEntry?->updated_at,
                'enteredBy' => $latestEntry?->user?->name,
            ];
        }

        $cumulativeActual = 0.0;
        foreach ($leafItems as $leaf) {
            foreach ($itemEntries[$leaf->getKey()] ?? [] as $entry) {
                $cumulativeActual += $totalCost > 0
                    ? ((float) $leaf->nominal_biaya / $totalCost) * (float) ($entry->actual_percentage ?? 0)
                    : 0.0;
            }
        }
        $cumulativeActual = min(100.0, $cumulativeActual);
        $volumeUnits = $leafItems->pluck('satuan')->filter()->unique()->values();
        $hasCompleteVolumes = $leafItems->isNotEmpty()
            && $leafItems->every(fn (RabItem $leaf): bool => $leaf->volume !== null && filled($leaf->satuan));
        $volumeProgress = $hasCompleteVolumes && $volumeUnits->count() === 1
            ? $leafItems->sum(function (RabItem $leaf) use ($itemEntries): float {
                $actual = collect($itemEntries[$leaf->getKey()] ?? [])->sum(fn (KurvaSWeeklyEntry $entry): float => (float) ($entry->actual_percentage ?? 0));

                return (float) ($leaf->volume ?? 0) * min(100.0, $actual) / 100;
            })
            : null;

        $itemEntriesForRow = $item ? ($itemEntries[$item->getKey()] ?? collect()) : collect();
        $latestNote = collect($weeklyValues)
            ->filter(fn (array $week): bool => filled($week['note']))
            ->last()['note'] ?? null;

        return [
            'type' => $type,
            'label' => $label,
            'item' => $item,
            'itemId' => $item?->getKey(),
            'level' => $type === 'item' && $item?->parent_item_id !== null ? 2 : 1,
            'isCategory' => $type !== 'item',
            'totalCost' => $totalCost,
            'weight' => $projectTotal > 0 ? ($totalCost / $projectTotal) * 100 : 0.0,
            'weekly' => $weeklyValues,
            'actualProgress' => $cumulativeActual,
            'weightedProgress' => $projectTotal > 0 ? ($totalCost / $projectTotal) * $cumulativeActual : 0.0,
            'volumeProgress' => $volumeProgress,
            'volumeUnit' => $volumeUnits->count() === 1 ? $volumeUnits->first() : null,
            'note' => $latestNote,
            'entries' => $itemEntriesForRow,
        ];
    }
}
