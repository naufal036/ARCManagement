<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SystemConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SystemConfigController extends Controller
{
    public function index()
    {
        $appName = $this->appNameConfig();

        $logs = ActivityLog::with('user.role')
            ->latest()
            ->paginate(10);

        return view('settings.index', compact('appName', 'logs'));
    }

    public function update(Request $request)
    {
        abort_unless(in_array($request->user()?->role?->name, ['Admin', 'Direktur'], true), 403, 'Hanya Admin atau Direktur yang dapat mengubah pengaturan sistem.');

        $request->validate([
            'app_name' => 'required|string|max:100',
        ]);

        $config = $this->appNameConfig();

        $payload = [
            'config_value' => $request->app_name,
            'updated_by' => Auth::id(),
        ];

        if (Schema::hasColumn('system_configs', 'nilai')) {
            $payload['nilai'] = $request->app_name;
        }

        $config->update($payload);
        SystemConfig::clearAppNameCache();

        ActivityLog::record(
            'Update Pengaturan Sistem',
            'Mengubah nama aplikasi menjadi "'.$request->app_name.'".',
            $config
        );

        return redirect()->route('settings.index')->with('success', 'Konfigurasi berhasil disimpan!');
    }

    private function appNameConfig(): SystemConfig
    {
        $config = SystemConfig::query()->where('config_key', 'app_name')->first();

        if ($config === null && Schema::hasColumn('system_configs', 'nama_pengaturan')) {
            $config = SystemConfig::query()->where('nama_pengaturan', 'app_name')->first();
        }

        if ($config === null) {
            $attributes = [
                'config_key' => 'app_name',
                'config_value' => 'ARC Management',
                'description' => 'Nama Aplikasi',
            ];

            if (Schema::hasColumn('system_configs', 'nama_pengaturan')) {
                $attributes['nama_pengaturan'] = 'app_name';
            }

            if (Schema::hasColumn('system_configs', 'nilai')) {
                $attributes['nilai'] = 'ARC Management';
            }

            return SystemConfig::query()->create($attributes);
        }

        $changed = false;

        if ($config->config_key === null && Schema::hasColumn('system_configs', 'config_key')) {
            $config->config_key = 'app_name';
            $changed = true;
        }

        if ($config->config_value === null && Schema::hasColumn('system_configs', 'nilai')) {
            $config->config_value = $config->nilai;
            $changed = true;
        }

        if ($changed) {
            $config->save();
        }

        return $config;
    }
}
