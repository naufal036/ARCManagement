<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('activity-logs:prune')]
#[Description('Hapus activity log yang lebih tua dari tujuh hari secara bertahap.')]
class PruneActivityLogs extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays(7);
        $deletedCount = 0;

        try {
            DB::table('activity_logs')
                ->where('created_at', '<', $cutoff)
                ->orderBy('id')
                ->chunkById(500, function (Collection $logs) use (&$deletedCount): void {
                    $deletedCount += DB::table('activity_logs')->whereIn('id', $logs->pluck('id'))->delete();
                });

            $this->info("Dihapus {$deletedCount} activity log yang melewati retensi tujuh hari.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::error('Pembersihan activity log gagal.', [
                'cutoff' => $cutoff->toIso8601String(),
                'exception' => $exception,
            ]);
            $this->error('Pembersihan activity log gagal. Detail tersedia pada application log.');

            return self::FAILURE;
        }
    }
}
