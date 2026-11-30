<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('activity_logs', 'properties')) {
                $table->json('properties')->nullable()->after('ip_address');
            }
            if (! Schema::hasIndex('activity_logs', 'activity_logs_subject_created_index')) {
                $table->index(
                    ['subject_type', 'subject_id', 'created_at'],
                    'activity_logs_subject_created_index'
                );
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            if (Schema::hasIndex('activity_logs', 'activity_logs_subject_created_index')) {
                $table->dropIndex('activity_logs_subject_created_index');
            }
            if (Schema::hasColumn('activity_logs', 'properties')) {
                $table->dropColumn('properties');
            }
        });
    }
};
