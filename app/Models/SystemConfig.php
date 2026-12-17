<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemConfig extends Model
{
    protected $fillable = [
        'config_key',
        'config_value',
        'description',
        'updated_by',
        'nama_pengaturan',
        'nilai',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function appName(string $default = 'ARCManagement'): string
    {
        try {
            if (! Schema::hasTable('system_configs')) {
                return $default;
            }

            return Cache::remember('system_config.app_name', 300, function () use ($default): string {
                $config = static::query()->where('config_key', 'app_name')->first();

                if ($config === null && Schema::hasColumn('system_configs', 'nama_pengaturan')) {
                    $config = static::query()->where('nama_pengaturan', 'app_name')->first();
                }

                $value = $config?->config_value ?? $config?->nilai;

                return filled($value) ? (string) $value : $default;
            });
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function clearAppNameCache(): void
    {
        Cache::forget('system_config.app_name');
    }
}
