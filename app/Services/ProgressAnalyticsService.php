<?php

namespace App\Services;

use App\Models\Proyek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ProgressAnalyticsService
{
    /**
     * Progress proyek stores cumulative actual progress. The S-Curve carries
     * the latest reported value forward for each project week.
     */
    public function forProject(Proyek $project): array
    {
        $empty = ['labels' => [], 'planned' => [], 'actual' => [], 'currentWeek' => 0, 'plannedProgress' => null, 'actualProgress' => 0.0, 'deviation' => null, 'pendingReports' => null, 'totalWeeks' => 0, 'baselineLabel' => 'Baseline estimasi belum dapat dihitung karena jadwal proyek belum lengkap.', 'weeks' => [], 'latestReportDate' => null, 'projectionDate' => null];
        if ($project->tanggal_mulai === null || $project->tanggal_selesai === null) {
            return $empty;
        }

        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = CarbonImmutable::parse($project->tanggal_selesai)->startOfDay();
        if ($end->lessThan($start)) {
            $empty['baselineLabel'] = 'Baseline estimasi tidak valid karena tanggal selesai mendahului tanggal mulai.';

            return $empty;
        }

        $totalWeeks = max(1, (int) ceil($start->diffInDays($end) / 7) + 1);
        $reportsQuery = $project->progressProyek()->with('user')->orderBy('tanggal_laporan')->orderBy('id');
        $reports = $reportsQuery->get();
        $weeklyReports = array_fill(1, $totalWeeks, null);
        foreach ($reports as $report) {
            $weeklyReports[$this->weekNumber($start, CarbonImmutable::parse($report->tanggal_laporan), $totalWeeks)] = $report;
        }

        $today = CarbonImmutable::today();
        $currentWeek = $today->lt($start) ? 0 : $this->weekNumber($start, $today, $totalWeeks);
        $labels = [];
        $planned = [];
        $actual = [];
        $weeks = [];
        $latestActual = 0.0;

        for ($week = 1; $week <= $totalWeeks; $week++) {
            $weekStart = $start->addWeeks($week - 1);
            $weekEnd = $weekStart->addDays(6)->min($end);
            $report = $weeklyReports[$week];
            if ($report !== null) {
                $latestActual = max($latestActual, min(100, (float) $report->persentase_progress));
            }
            $plannedValue = $totalWeeks === 1 ? 100.0 : (($week - 1) / ($totalWeeks - 1)) * 100;
            $labels[] = 'Minggu '.$week;
            $planned[] = round($plannedValue, 2);
            $actual[] = round($latestActual, 2);
            $weeks[] = ['number' => $week, 'start' => $weekStart, 'end' => $weekEnd, 'planned' => round($plannedValue, 2), 'actual' => round($latestActual, 2), 'deviation' => round($latestActual - $plannedValue, 2), 'report' => $report];
        }

        $currentIndex = max(0, min($totalWeeks - 1, $currentWeek - 1));
        $plannedProgress = $currentWeek > 0 ? $planned[$currentIndex] : 0.0;
        $actualProgress = $currentWeek > 0 ? $actual[$currentIndex] : 0.0;
        $validElapsedWeeks = $currentWeek > 0 ? collect($weeks)->take($currentWeek)->filter(fn (array $week): bool => $week['report'] !== null)->count() : 0;
        $latestReport = $reports->last();

        return ['labels' => $labels, 'planned' => $planned, 'actual' => $actual, 'currentWeek' => $currentWeek, 'plannedProgress' => round($plannedProgress, 2), 'actualProgress' => round($actualProgress, 2), 'deviation' => round($actualProgress - $plannedProgress, 2), 'pendingReports' => $currentWeek > 0 ? max(0, $currentWeek - $validElapsedWeeks) : 0, 'totalWeeks' => $totalWeeks, 'baselineLabel' => 'Baseline linear dari jadwal proyek (estimasi, bukan baseline kontraktual atau bobot RAB).', 'weeks' => $weeks, 'latestReportDate' => $latestReport?->tanggal_laporan, 'projectionDate' => $this->projectionDate($reports, $latestActual)];
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, number: int} */
    public function periodFor(Proyek $project, CarbonImmutable $date): array
    {
        $start = CarbonImmutable::parse($project->tanggal_mulai)->startOfDay();
        $end = $project->tanggal_selesai ? CarbonImmutable::parse($project->tanggal_selesai)->startOfDay() : $date;
        $number = $this->weekNumber($start, $date, max(1, (int) ceil($start->diffInDays($end) / 7) + 1));
        $periodStart = $start->addWeeks($number - 1);

        return ['start' => $periodStart, 'end' => $periodStart->addDays(6)->min($end), 'number' => $number];
    }

    private function weekNumber(CarbonImmutable $start, CarbonImmutable $date, int $totalWeeks): int
    {
        return min($totalWeeks, max(1, (int) floor($start->diffInDays($date) / 7) + 1));
    }

    private function projectionDate(Collection $reports, float $latestActual): ?CarbonImmutable
    {
        if ($reports->count() < 2 || $latestActual >= 100) {
            return null;
        }
        $first = $reports->first();
        $last = $reports->last();
        $days = max(1, CarbonImmutable::parse($first->tanggal_laporan)->diffInDays(CarbonImmutable::parse($last->tanggal_laporan)));
        $rate = ((float) $last->persentase_progress - (float) $first->persentase_progress) / $days;
        if ($rate <= 0) {
            return null;
        }

        return CarbonImmutable::parse($last->tanggal_laporan)->addDays((int) ceil((100 - $latestActual) / $rate));
    }
}
