<?php

namespace App\Services;

use App\Models\ProgressProyek;
use App\Models\Proyek;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ProgressAnalyticsService
{
    public function __construct(private readonly KurvaSService $kurvaS) {}

    /** @return array<string, mixed> */
    public function forProject(Proyek $project): array
    {
        $itemCurve = $this->kurvaS->forProject($project);
        if ($itemCurve['hasWorkItems']) {
            return $this->fromWorkItems($project, $itemCurve);
        }

        $empty = [
            'labels' => [], 'planned' => [], 'actual' => [], 'plannedWeekly' => [], 'plannedCumulative' => [],
            'actualWeekly' => [], 'actualCumulative' => [], 'plannedOverrides' => [], 'actualOverrides' => [],
            'weeklyDeviationOverrides' => [], 'cumulativeDeviationOverrides' => [], 'currentWeek' => 0, 'plannedProgress' => null,
            'actualProgress' => 0.0, 'deviation' => null, 'pendingReports' => null, 'totalWeeks' => 0,
            'baselineLabel' => 'Jadwal proyek belum lengkap.', 'weeks' => [], 'weeklyRows' => [],
            'latestReportDate' => null, 'projectionDate' => null, 'largestDeviation' => null,
            'trend' => 'Belum cukup data', 'weeklyFieldsAvailable' => $this->weeklyFieldsAvailable(),
            'hasWorkItems' => false,
        ];

        if ($project->tanggal_mulai === null) {
            return $empty;
        }

        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = $project->tanggal_selesai === null ? null : CarbonImmutable::parse($project->tanggal_selesai)->startOfDay();
        if ($end?->lessThan($start)) {
            $empty['baselineLabel'] = 'Baseline tidak valid karena tanggal selesai mendahului tanggal mulai.';

            return $empty;
        }

        $reportsQuery = $project->progressProyek()->with('user');
        if ($this->weeklyFieldsAvailable()) {
            $reportsQuery->orderBy('week_number');
        }
        $reports = $reportsQuery->orderBy('tanggal_laporan')->orderBy('id')->get();
        $today = CarbonImmutable::today();
        $scheduledWeeks = $end === null
            ? ($today->lt($start) ? 1 : max(1, (int) floor($start->diffInDays($today) / 7) + 1))
            : (int) ceil($start->diffInDays($end) / 7) + 1;
        $totalWeeks = max(1, $scheduledWeeks, (int) ($reports->max('week_number') ?? 0));
        $reportsByWeek = $this->reportsByWeek($reports, $start, $totalWeeks);
        $usesWeeklyInput = $this->weeklyFieldsAvailable();
        $labels = $planned = $actual = $plannedWeekly = $actualWeekly = $plannedCumulative = $actualCumulative = [];
        $plannedOverrides = $actualOverrides = $weeklyDeviationOverrides = $cumulativeDeviationOverrides = $weeks = [];
        $plannedTotal = 0.0;
        $actualTotal = 0.0;

        for ($number = 1; $number <= $totalWeeks; $number++) {
            $period = $this->periodForWeek($project, $number);
            $report = $reportsByWeek->get($number);
            $weeklyPlan = $report?->planned_percentage !== null ? (float) $report->planned_percentage : 0.0;
            $weeklyActual = $report?->weekly_realization !== null ? (float) $report->weekly_realization : $this->legacyWeeklyActual($report, $actualTotal);
            $plannedTotal = $this->bounded($plannedTotal + $weeklyPlan);
            $actualTotal = $this->bounded($actualTotal + $weeklyActual);
            $weeklyDeviation = $this->boundedDeviation($weeklyActual - $weeklyPlan);
            $cumulativeDeviation = $this->boundedDeviation($actualTotal - $plannedTotal);

            $labels[] = 'Minggu '.$number;
            $planned[] = $plannedTotal;
            $actual[] = $actualTotal;
            $plannedWeekly[] = $this->number($weeklyPlan);
            $actualWeekly[] = $this->number($weeklyActual);
            $plannedCumulative[] = $plannedTotal;
            $actualCumulative[] = $actualTotal;
            $plannedOverrides[] = $report?->planned_cumulative_override === null ? null : (float) $report->planned_cumulative_override;
            $actualOverrides[] = $report?->actual_cumulative_override === null ? null : (float) $report->actual_cumulative_override;
            $weeklyDeviationOverrides[] = $report?->weekly_deviation_override === null ? null : (float) $report->weekly_deviation_override;
            $cumulativeDeviationOverrides[] = $report?->cumulative_deviation_override === null ? null : (float) $report->cumulative_deviation_override;
            $weeks[] = [
                'number' => $number, 'start' => $period['start'], 'end' => $period['end'],
                'plannedWeekly' => $this->number($weeklyPlan), 'planned' => $plannedTotal,
                'actualWeekly' => $this->number($weeklyActual), 'actual' => $actualTotal,
                'deviation' => $cumulativeDeviation, 'weeklyDeviation' => $weeklyDeviation, 'report' => $report,
            ];
        }

        $currentWeek = $today->lt($start) ? 0 : min($totalWeeks, (int) floor($start->diffInDays($today) / 7) + 1);
        $currentIndex = max(0, min($totalWeeks - 1, $currentWeek - 1));
        $latestReport = $reports->sortBy('tanggal_laporan')->last();
        $largestDeviation = collect($weeks)->sortByDesc(fn (array $week): float => abs($week['deviation']))->first();
        $observedActuals = collect($actualCumulative)->filter(fn (float $value): bool => $value > 0)->values();

        return [
            'labels' => $labels, 'planned' => $planned, 'actual' => $actual,
            'plannedWeekly' => $plannedWeekly, 'plannedCumulative' => $plannedCumulative,
            'actualWeekly' => $actualWeekly, 'actualCumulative' => $actualCumulative,
            'plannedOverrides' => $plannedOverrides, 'actualOverrides' => $actualOverrides,
            'weeklyDeviationOverrides' => $weeklyDeviationOverrides, 'cumulativeDeviationOverrides' => $cumulativeDeviationOverrides,
            'currentWeek' => $currentWeek,
            'plannedProgress' => $currentWeek > 0 ? $planned[$currentIndex] : 0.0,
            'actualProgress' => $currentWeek > 0 ? $actual[$currentIndex] : 0.0,
            'deviation' => $currentWeek > 0 ? $weeks[$currentIndex]['deviation'] : null,
            'pendingReports' => $currentWeek > 0 ? max(0, $currentWeek - $reportsByWeek->count()) : 0,
            'totalWeeks' => $totalWeeks,
            'baselineLabel' => $usesWeeklyInput ? 'Rencana berasal dari input mingguan; realisasi menggunakan input mingguan atau laporan legacy yang tersimpan. Kumulatif dihitung dari data tersimpan dan override.' : 'Kolom input mingguan belum tersedia; baseline rencana tidak ditampilkan sebagai angka estimasi.',
            'weeks' => $weeks, 'weeklyRows' => $weeks, 'latestReportDate' => $latestReport?->tanggal_laporan,
            'projectionDate' => $this->projectionDate($reports, $actualTotal), 'largestDeviation' => $largestDeviation,
            'trend' => $observedActuals->count() < 2 ? 'Belum cukup data' : ($observedActuals->last() >= $observedActuals->first() ? 'Meningkat' : 'Menurun'),
            'weeklyFieldsAvailable' => $usesWeeklyInput,
            'hasWorkItems' => false,
        ];
    }

    public function hasWorkItems(Proyek $project): bool
    {
        return $this->kurvaS->hasWorkItems($project);
    }

    /**
     * @param  array<string, mixed>  $curve
     * @return array<string, mixed>
     */
    private function fromWorkItems(Proyek $project, array $curve): array
    {
        $reports = $project->progressProyek()
            ->whereNotNull('week_number')
            ->with('user')
            ->orderBy('week_number')
            ->get();
        $reportsByWeek = $reports->keyBy(fn (ProgressProyek $report): int => (int) $report->week_number);
        $weeks = [];
        $planned = [];
        $actual = [];
        $plannedWeeklyList = [];
        $actualWeeklyList = [];
        $plannedOverrides = [];
        $actualOverrides = [];
        $weeklyDeviationOverrides = [];
        $cumulativeDeviationOverrides = [];
        $deviationList = [];
        $plannedTotal = 0.0;
        $actualTotal = 0.0;

        foreach ($curve['weeks'] as $week) {
            $report = $reportsByWeek->get($week['number']);
            $plannedWeekly = $report?->planned_percentage !== null ? (float) $report->planned_percentage : (float) $week['planned'];
            $actualWeekly = $report?->weekly_realization !== null ? (float) $report->weekly_realization : (float) $week['actual'];
            $plannedTotal = $this->bounded($plannedTotal + $plannedWeekly);
            $actualTotal = $this->bounded($actualTotal + $actualWeekly);
            $weeklyDeviation = $this->boundedDeviation($actualWeekly - $plannedWeekly);
            $cumulativeDeviation = $this->boundedDeviation($actualTotal - $plannedTotal);

            $planned[] = $plannedTotal;
            $actual[] = $actualTotal;
            $plannedWeeklyList[] = $this->number($plannedWeekly);
            $actualWeeklyList[] = $this->number($actualWeekly);
            $plannedOverrides[] = $report?->planned_cumulative_override === null ? null : (float) $report->planned_cumulative_override;
            $actualOverrides[] = $report?->actual_cumulative_override === null ? null : (float) $report->actual_cumulative_override;
            $weeklyDeviationOverrides[] = $report?->weekly_deviation_override === null ? null : (float) $report->weekly_deviation_override;
            $cumulativeDeviationOverrides[] = $report?->cumulative_deviation_override === null ? null : (float) $report->cumulative_deviation_override;
            $deviationList[] = $cumulativeDeviation;

            $weeks[] = [
                'number' => $week['number'],
                'label' => $week['label'] ?? ('M'.$week['number']),
                'start' => $week['start'],
                'end' => $week['end'],
                'plannedWeekly' => $this->number($plannedWeekly),
                'planned' => $plannedTotal,
                'plannedCumulative' => $plannedTotal,
                'actualWeekly' => $this->number($actualWeekly),
                'actual' => $actualTotal,
                'actualCumulative' => $actualTotal,
                'deviation' => $cumulativeDeviation,
                'weeklyDeviation' => $weeklyDeviation,
                'report' => $report,
                'hasEntries' => $week['hasEntries'],
                'enteredAt' => $week['enteredAt'],
                'enteredBy' => $week['enteredBy'],
            ];
        }

        $currentWeek = $curve['currentWeek'];
        $currentIndex = $currentWeek - 1;
        $observedActuals = collect($actual)->filter(fn (float $value): bool => $value > 0)->values();
        $latestReport = $reports->sortBy('tanggal_laporan')->last();
        $largestDeviation = collect($weeks)->sortByDesc(fn (array $week): float => abs($week['deviation']))->first();
        $pendingReports = $currentWeek > 0
            ? collect(range(1, $currentWeek))->filter(fn (int $number): bool => ! ($curve['hasEntriesByWeek'][$number] ?? false))->count()
            : 0;

        return [
            'labels' => $curve['labels'],
            'planned' => $planned,
            'actual' => $actual,
            'plannedWeekly' => $plannedWeeklyList,
            'plannedCumulative' => $planned,
            'actualWeekly' => $actualWeeklyList,
            'actualCumulative' => $actual,
            'plannedOverrides' => $plannedOverrides,
            'actualOverrides' => $actualOverrides,
            'weeklyDeviationOverrides' => $weeklyDeviationOverrides,
            'cumulativeDeviationOverrides' => $cumulativeDeviationOverrides,
            'currentWeek' => $currentWeek,
            'plannedProgress' => $currentWeek > 0 ? ($planned[$currentIndex] ?? null) : null,
            'actualProgress' => $currentWeek > 0 ? ($actual[$currentIndex] ?? 0.0) : 0.0,
            'deviation' => $currentWeek > 0 ? ($deviationList[$currentIndex] ?? null) : null,
            'pendingReports' => $pendingReports,
            'totalWeeks' => $curve['totalWeeks'],
            'baselineLabel' => 'Rencana dan realisasi dihitung berbobot dari biaya setiap uraian pekerjaan. Kumulatif dan deviasi dihitung ulang dari input mingguan tersimpan.',
            'weeks' => $weeks,
            'weeklyRows' => $weeks,
            'latestReportDate' => $latestReport?->tanggal_laporan,
            'projectionDate' => null,
            'largestDeviation' => $largestDeviation,
            'trend' => $observedActuals->count() < 2 ? 'Belum cukup data' : ($observedActuals->last() >= $observedActuals->first() ? 'Meningkat' : 'Menurun'),
            'weeklyFieldsAvailable' => $this->weeklyFieldsAvailable(),
            'hasWorkItems' => true,
            'itemCurve' => $curve,
        ];
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, number: int} */
    public function periodFor(Proyek $project, CarbonImmutable $date): array
    {
        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $number = max(1, (int) floor($start->diffInDays($date) / 7) + 1);

        return $this->periodForWeek($project, $number);
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, number: int} */
    public function periodForWeek(Proyek $project, int $number): array
    {
        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = $project->tanggal_selesai ? CarbonImmutable::parse($project->tanggal_selesai)->startOfDay() : null;
        $periodStart = $start->addWeeks(max(0, $number - 1));
        $periodEnd = $periodStart->addDays(6);
        if ($end !== null && $periodEnd->greaterThan($end) && $periodStart->lessThanOrEqualTo($end)) {
            $periodEnd = $end;
        }

        return ['start' => $periodStart, 'end' => $periodEnd, 'number' => $number];
    }

    public function weeklyFieldsAvailable(): bool
    {
        return Schema::hasColumn('progress_proyek', 'week_number') && Schema::hasColumn('progress_proyek', 'planned_percentage') && Schema::hasColumn('progress_proyek', 'weekly_realization');
    }

    public function weeklyOverridesAvailable(): bool
    {
        return Schema::hasColumn('progress_proyek', 'planned_cumulative_override')
            && Schema::hasColumn('progress_proyek', 'actual_cumulative_override')
            && Schema::hasColumn('progress_proyek', 'weekly_deviation_override')
            && Schema::hasColumn('progress_proyek', 'cumulative_deviation_override');
    }

    /** @param EloquentCollection<int, ProgressProyek> $reports */
    private function reportsByWeek(EloquentCollection $reports, CarbonImmutable $start, int $totalWeeks): Collection
    {
        return $reports->mapWithKeys(function (ProgressProyek $report) use ($start, $totalWeeks): array {
            $week = $report->week_number ?: min($totalWeeks, max(1, (int) floor($start->diffInDays(CarbonImmutable::parse($report->tanggal_laporan)) / 7) + 1));

            return [(int) $week => $report];
        });
    }

    private function legacyWeeklyActual(?ProgressProyek $report, float $previous): float
    {
        return $report === null ? 0.0 : max(0.0, (float) $report->persentase_progress - $previous);
    }

    private function bounded(float|int|string $value): float
    {
        return round(min(100.0, max(0.0, (float) $value)), 2);
    }

    private function boundedDeviation(float|int|string $value): float
    {
        return round(max(-100.0, min(100.0, (float) $value)), 2);
    }

    private function number(float $value): float
    {
        return round(max(0.0, min(100.0, $value)), 2);
    }

    private function projectionDate(Collection $reports, float $latestActual): ?CarbonImmutable
    {
        if ($reports->count() < 2 || $latestActual >= 100) {
            return null;
        }
        $ordered = $reports->sortBy('tanggal_laporan');
        $first = $ordered->first();
        $last = $ordered->last();
        $days = max(1, CarbonImmutable::parse($first->tanggal_laporan)->diffInDays(CarbonImmutable::parse($last->tanggal_laporan)));
        $rate = ((float) $last->persentase_progress - (float) $first->persentase_progress) / $days;
        if ($rate <= 0) {
            return null;
        }

        return CarbonImmutable::parse($last->tanggal_laporan)->addDays((int) ceil((100 - $latestActual) / $rate));
    }
}
