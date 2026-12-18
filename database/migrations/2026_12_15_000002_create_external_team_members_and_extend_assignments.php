<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('external_team_members')) {
            Schema::create('external_team_members', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('expertise')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index('name');
            });
        }

        if (Schema::hasTable('project_assignments')) {
            Schema::table('project_assignments', function (Blueprint $table): void {
                if (! Schema::hasColumn('project_assignments', 'external_member_id')) {
                    $table->foreignId('external_member_id')->nullable()->after('user_id')->constrained('external_team_members')->nullOnDelete();
                }
                if (Schema::hasColumn('project_assignments', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->change();
                }
            });
            Schema::table('project_assignments', function (Blueprint $table): void {
                $table->index(['project_id', 'external_member_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_assignments') && Schema::hasColumn('project_assignments', 'external_member_id')) {
            Schema::table('project_assignments', function (Blueprint $table): void {
                $table->dropForeign(['external_member_id']);
                $table->dropIndex(['project_id', 'external_member_id']);
                $table->dropColumn('external_member_id');
            });
        }

        if (Schema::hasTable('external_team_members')) {
            Schema::drop('external_team_members');
        }
    }
};
