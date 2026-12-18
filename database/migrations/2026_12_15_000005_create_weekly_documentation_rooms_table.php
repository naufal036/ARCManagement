<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('weekly_documentations')) {
            return;
        }

        if (! Schema::hasTable('weekly_documentation_rooms')) {
            Schema::create('weekly_documentation_rooms', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('weekly_documentation_id')->constrained('weekly_documentations')->cascadeOnDelete();
                $table->string('name', 150);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['weekly_documentation_id', 'name'], 'wd_rooms_weekly_name_unique');
            });
        }

        if (Schema::hasTable('weekly_documentation_photos') && ! Schema::hasColumn('weekly_documentation_photos', 'weekly_documentation_room_id')) {
            Schema::table('weekly_documentation_photos', function (Blueprint $table): void {
                $table->foreignId('weekly_documentation_room_id')
                    ->nullable()
                    ->after('weekly_documentation_id')
                    ->constrained('weekly_documentation_rooms')
                    ->cascadeOnDelete();
            });
        }

        // Migrasi aman data foto lama: hubungkan foto yang belum memiliki ruangan ke ruangan "Dokumentasi Umum"
        $weeklyIdsWithOrphanPhotos = DB::table('weekly_documentation_photos')
            ->whereNull('weekly_documentation_room_id')
            ->distinct()
            ->pluck('weekly_documentation_id');

        foreach ($weeklyIdsWithOrphanPhotos as $weeklyId) {
            $weekly = DB::table('weekly_documentations')->where('id', $weeklyId)->first();
            if ($weekly === null) {
                continue;
            }

            $roomId = DB::table('weekly_documentation_rooms')
                ->where('weekly_documentation_id', $weeklyId)
                ->where('name', 'Dokumentasi Umum')
                ->value('id');

            if ($roomId === null) {
                $roomId = DB::table('weekly_documentation_rooms')->insertGetId([
                    'weekly_documentation_id' => $weeklyId,
                    'name' => 'Dokumentasi Umum',
                    'created_by' => $weekly->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('weekly_documentation_photos')
                ->where('weekly_documentation_id', $weeklyId)
                ->whereNull('weekly_documentation_room_id')
                ->update(['weekly_documentation_room_id' => $roomId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('weekly_documentation_photos') && Schema::hasColumn('weekly_documentation_photos', 'weekly_documentation_room_id')) {
            Schema::table('weekly_documentation_photos', function (Blueprint $table): void {
                $table->dropForeign(['weekly_documentation_room_id']);
                $table->dropColumn('weekly_documentation_room_id');
            });
        }

        Schema::dropIfExists('weekly_documentation_rooms');
    }
};
