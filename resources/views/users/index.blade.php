<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Pengaturan sistem</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Manajemen Pengguna</h2>
            </div>
            <a href="{{ route('users.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                Tambah Pengguna
            </a>
        </div>
    </x-slot>

    <div class="space-y-6 px-4 py-6 sm:px-6">
        <div class="overflow-hidden rounded-2xl border border-[#E3E8EF] bg-white shadow-sm">
            <div class="border-b border-[#E3E8EF] px-6 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <h3 class="text-base font-bold text-[#0A2342]">Daftar Pengguna</h3>
                    <form method="GET" class="flex flex-wrap gap-2">
                        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau email" class="min-h-10 rounded-xl border-[#D7E0EA] text-sm">
                        <select name="status" class="min-h-10 rounded-xl border-[#D7E0EA] text-sm">
                            <option value="active" @selected(($filters['status'] ?? 'active') === 'active')>Aktif</option>
                            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
                            @if ($archiveAvailable)<option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Diarsipkan</option>@endif
                        </select>
                        <button class="rounded-xl bg-[#142D50] px-3 py-2 text-sm font-semibold text-white">Filter</button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E3E8EF] text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Nama</th>
                            <th class="px-5 py-3.5 text-left">Email</th>
                            <th class="px-5 py-3.5 text-left">Role</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E3E8EF] bg-white">
                        @forelse ($users as $user)
                            <tr class="transition hover:bg-[#F8FAFC]">
                                <td class="px-5 py-4 font-semibold text-[#0A2342]">{{ $user->name }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $user->email }}</td>
                                <td class="px-5 py-4 text-[#43546A]">{{ $user->role ? $user->role->name : 'Tidak Ada' }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->status == 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $user->status == 'active' ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <a href="{{ route('users.edit', $user->id) }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                                        Edit
                                    </a>
                                    @if ($archiveAvailable && $user->archived_at)
                                        <form method="POST" action="{{ route('users.restore', $user) }}" class="inline">@csrf @method('PATCH')<button class="ml-2 text-xs font-semibold text-emerald-700 hover:underline">Pulihkan</button></form>
                                    @elseif ($archiveAvailable)
                                        <form method="POST" action="{{ route('users.archive', $user) }}" class="inline" onsubmit="return confirm('Arsipkan pengguna ini? Riwayat dan relasinya tetap dipertahankan.')">@csrf @method('PATCH')<button class="ml-2 text-xs font-semibold text-amber-700 hover:underline">Arsipkan</button></form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-[#64748B]">
                                    Belum ada data pengguna.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E3E8EF] px-6 py-4">{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
