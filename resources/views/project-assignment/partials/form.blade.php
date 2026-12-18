<div>
    <label for="member_type" class="mb-1 block font-medium text-gray-700">Jenis anggota</label>
    <select id="member_type" name="member_type" required class="w-full rounded border-gray-300 shadow-sm" onchange="document.getElementById('external-member-fields').classList.toggle('hidden', this.value !== 'external'); document.getElementById('internal-member-field').classList.toggle('hidden', this.value === 'external');">
        <option value="internal" @selected(old('member_type', $assignment?->external_member_id ? 'external' : 'internal') === 'internal')>Internal</option>
        <option value="external" @selected(old('member_type', $assignment?->external_member_id ? 'external' : 'internal') === 'external')>Eksternal / freelance</option>
    </select>
</div>
<div>
    <label for="project_id" class="mb-1 block font-medium text-gray-700">Proyek</label>
    <select id="project_id" name="project_id" required class="w-full rounded border-gray-300 shadow-sm">
        <option value="">-- Pilih proyek --</option>
        @foreach ($proyeks as $proyek)
            <option value="{{ $proyek->id }}" @selected((string) old('project_id', $assignment?->project_id) === (string) $proyek->id)>{{ $proyek->nama_proyek }}</option>
        @endforeach
    </select>
    @error('project_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div id="external-member-fields" class="space-y-3 rounded-xl border border-amber-200 bg-amber-50 p-4 {{ old('member_type', $assignment?->external_member_id ? 'external' : 'internal') === 'external' ? '' : 'hidden' }}">
    <p class="text-sm font-semibold text-amber-900">Data anggota eksternal</p>
    <input type="hidden" name="external_member_id" value="{{ old('external_member_id', $assignment?->external_member_id) }}">
    <div><label for="external_name" class="mb-1 block text-sm font-medium text-gray-700">Nama lengkap</label><input id="external_name" name="external_name" value="{{ old('external_name', $assignment?->externalMember?->name) }}" class="w-full rounded border-gray-300"></div>
    <div class="grid gap-3 sm:grid-cols-2"><div><label for="external_phone" class="mb-1 block text-sm font-medium text-gray-700">Telepon</label><input id="external_phone" name="external_phone" value="{{ old('external_phone', $assignment?->externalMember?->phone) }}" class="w-full rounded border-gray-300"></div><div><label for="external_email" class="mb-1 block text-sm font-medium text-gray-700">Email</label><input id="external_email" name="external_email" type="email" value="{{ old('external_email', $assignment?->externalMember?->email) }}" class="w-full rounded border-gray-300"></div></div>
    <div><label for="external_expertise" class="mb-1 block text-sm font-medium text-gray-700">Keahlian / bidang</label><input id="external_expertise" name="external_expertise" value="{{ old('external_expertise', $assignment?->externalMember?->expertise) }}" class="w-full rounded border-gray-300"></div>
    <div><label for="external_notes" class="mb-1 block text-sm font-medium text-gray-700">Keterangan</label><textarea id="external_notes" name="external_notes" rows="2" class="w-full rounded border-gray-300">{{ old('external_notes', $assignment?->externalMember?->notes) }}</textarea></div>
</div>
<div>
    <label for="npwp" class="mb-1 block font-medium text-gray-700">{{ __('Dokumen NPWP') }}</label>
    <input id="npwp" name="npwp" type="file" accept="application/pdf,image/jpeg,image/png" class="w-full rounded border-gray-300 shadow-sm">
    @if ($assignment?->npwp_path)
        <p class="mt-1 text-xs text-gray-500">{{ __('File saat ini') }}: {{ $assignment->npwp_file_name }}</p>
    @endif
    @error('npwp') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="skk" class="mb-1 block font-medium text-gray-700">{{ __('Dokumen SKK') }}</label>
    <input id="skk" name="skk" type="file" accept="application/pdf,image/jpeg,image/png" class="w-full rounded border-gray-300 shadow-sm">
    @if ($assignment?->skk_path)
        <p class="mt-1 text-xs text-gray-500">{{ __('File saat ini') }}: {{ $assignment->skk_file_name }}</p>
    @endif
    @error('skk') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div id="internal-member-field" class="{{ old('member_type', $assignment?->external_member_id ? 'external' : 'internal') === 'external' ? 'hidden' : '' }}">
    <label for="user_id" class="mb-1 block font-medium text-gray-700">Anggota</label>
    <select id="user_id" name="user_id" class="w-full rounded border-gray-300 shadow-sm">
        <option value="">-- Pilih anggota --</option>
        @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((string) old('user_id', $assignment?->user_id) === (string) $user->id)>{{ $user->name }}</option>
        @endforeach
    </select>
    @error('user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="role_in_project" class="mb-1 block font-medium text-gray-700">Posisi di proyek</label>
    <input id="role_in_project" name="role_in_project" value="{{ old('role_in_project', $assignment?->role_in_project) }}" required class="w-full rounded border-gray-300 shadow-sm">
    @error('role_in_project') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="assigned_date" class="mb-1 block font-medium text-gray-700">Tanggal penugasan</label>
    <input id="assigned_date" name="assigned_date" type="date" value="{{ old('assigned_date', $assignment?->assigned_date?->format('Y-m-d')) }}" required class="w-full rounded border-gray-300 shadow-sm">
    @error('assigned_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
<div>
    <label for="status" class="mb-1 block font-medium text-gray-700">Status penugasan</label>
    <select id="status" name="status" required class="w-full rounded border-gray-300 shadow-sm">
        @foreach (['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $assignment?->status ?? 'active') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
