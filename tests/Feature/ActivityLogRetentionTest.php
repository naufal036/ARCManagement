<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('prunes old activity logs in chunks and keeps rows at the seven day boundary', function (): void {
    $this->travelTo(now()->startOfSecond());
    $user = User::factory()->create();
    $cutoff = now()->subDays(7);
    $oldTimestamp = $cutoff->copy()->subSecond()->toDateTimeString();
    $nowTimestamp = now()->toDateTimeString();
    $oldLogs = [];

    foreach (range(1, 501) as $index) {
        $oldLogs[] = [
            'user_id' => $user->getKey(),
            'activity' => 'Old activity '.$index,
            'description' => null,
            'created_at' => $oldTimestamp,
            'updated_at' => $oldTimestamp,
        ];
    }

    DB::table('activity_logs')->insert($oldLogs);
    DB::table('activity_logs')->insert([
        'user_id' => $user->getKey(),
        'activity' => 'At retention boundary',
        'created_at' => $cutoff,
        'updated_at' => $cutoff,
    ]);
    DB::table('activity_logs')->insert([
        'user_id' => $user->getKey(),
        'activity' => 'Recent activity',
        'created_at' => $nowTimestamp,
        'updated_at' => $nowTimestamp,
    ]);

    $this->artisan('activity-logs:prune')
        ->assertSuccessful()
        ->expectsOutput('Dihapus 501 activity log yang melewati retensi tujuh hari.');

    $this->assertDatabaseCount('activity_logs', 2);
    $this->assertDatabaseHas('activity_logs', ['activity' => 'At retention boundary']);
    $this->assertDatabaseHas('activity_logs', ['activity' => 'Recent activity']);
    $this->assertDatabaseHas('users', ['id' => $user->getKey()]);

    $this->artisan('activity-logs:prune')
        ->assertSuccessful()
        ->expectsOutput('Dihapus 0 activity log yang melewati retensi tujuh hari.');

    $this->travelBack();
});
