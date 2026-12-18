<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rabs') && ! Schema::hasColumn('rabs', 'recipient_id')) {
            Schema::table('rabs', fn (Blueprint $table) => $table->foreignId('recipient_id')->nullable()->after('submitted_by')->constrained('users')->nullOnDelete());
        }
        if (! Schema::hasTable('rab_workflow_histories')) {
            Schema::create('rab_workflow_histories', function (Blueprint $table): void {
                $table->id(); $table->foreignId('rab_id')->constrained('rabs')->cascadeOnDelete(); $table->foreignId('actor_id')->constrained('users')->restrictOnDelete(); $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('status', 30); $table->text('note')->nullable(); $table->timestamps(); $table->index(['recipient_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_workflow_histories');
        if (Schema::hasTable('rabs') && Schema::hasColumn('rabs', 'recipient_id')) {
            Schema::table('rabs', function (Blueprint $table): void { $table->dropForeign(['recipient_id']); $table->dropColumn('recipient_id'); });
        }
    }
};
