<x-app-layout>
    <x-slot name="header"><h2 class="text-2xl font-bold tracking-tight text-[#0A2342]">Edit Kategori Dokumen</h2></x-slot>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))<div role="status" class="mx-auto mb-4 max-w-2xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if ($errors->any())<div role="alert" class="mx-auto mb-4 max-w-2xl rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('kategori-dokumen.update', $kategoriDokumen) }}" class="mx-auto max-w-2xl space-y-5 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            @csrf @method('PUT')
            <p class="rounded-xl bg-[#F8FAFC] px-4 py-3 text-sm text-[#5B6B80]">Kode kategori: <span class="font-mono font-semibold">{{ $kategoriDokumen->kode_kategori }}</span></p>
            <div><label for="nama_kategori" class="block text-sm font-semibold text-[#0F1B2D]">Nama jenis dokumen</label><input id="nama_kategori" name="nama_kategori" list="planning-document-types" value="{{ old('nama_kategori', $kategoriDokumen->nama_kategori) }}" required class="mt-1 w-full rounded-xl border-[#D7E0EA] focus:border-[#14B8A6] focus:ring-[#14B8A6]"><datalist id="planning-document-types">@foreach ($suggestedTypes as $suggestedType)<option value="{{ $suggestedType }}">@endforeach</datalist>@error('nama_kategori')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            <div><label for="deskripsi" class="block text-sm font-semibold text-[#0F1B2D]">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="4" class="mt-1 w-full rounded-xl border-[#D7E0EA] focus:border-[#14B8A6] focus:ring-[#14B8A6]">{{ old('deskripsi', $kategoriDokumen->deskripsi) }}</textarea></div>
            <div><label for="parent_id" class="block text-sm font-semibold text-[#0F1B2D]">Kategori induk <span class="font-normal text-[#8A97A8]">(opsional)</span></label><select id="parent_id" name="parent_id" class="mt-1 w-full rounded-xl border-[#D7E0EA]"><option value="">Kategori utama</option>@foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $kategoriDokumen->parent_id) == $parent->id)>{{ $parent->parent?->nama_kategori ? $parent->parent->nama_kategori.' / ' : '' }}{{ $parent->nama_kategori }}</option>@endforeach</select>@error('parent_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            <div><label for="status" class="block text-sm font-semibold text-[#0F1B2D]">Status</label><select id="status" name="status" required class="mt-1 w-full rounded-xl border-[#D7E0EA]"><option value="active" @selected(old('status', $kategoriDokumen->status) === 'active')>Aktif</option><option value="inactive" @selected(old('status', $kategoriDokumen->status) === 'inactive')>Nonaktif</option></select>@error('status')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            <div class="flex gap-3"><button class="rounded-xl bg-[#0A2342] px-4 py-2.5 text-sm font-semibold text-white">Simpan Perubahan</button><a href="{{ route('kategori-dokumen.index') }}" class="rounded-xl border border-[#D7E0EA] px-4 py-2.5 text-sm font-semibold text-[#5B6B80]">Batal</a></div>
        </form>

        @if ($templateAvailable)
        <section class="mx-auto mt-6 max-w-2xl space-y-4 rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-[0_8px_24px_rgba(15,27,45,0.05)]">
            <div><h3 class="font-bold text-[#142D50]">Template Dokumen</h3><p class="mt-1 text-sm text-[#5B6B80]">Template disimpan privat. Maksimum 50 MB; PDF dan gambar dapat dipratinjau.</p></div>
            @if ($kategoriDokumen->template_path)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#F5F7FA] px-4 py-3"><div><p class="font-semibold text-[#142D50]">{{ $kategoriDokumen->template_name }}</p><p class="mt-1 text-xs text-slate-500">{{ strtoupper(pathinfo($kategoriDokumen->template_name, PATHINFO_EXTENSION)) }} · {{ number_format(($kategoriDokumen->template_size ?? 0) / 1024, 1) }} KB</p></div><form method="POST" action="{{ route('kategori-dokumen.template.destroy', $kategoriDokumen) }}" onsubmit="return confirm('Hapus template kategori ini?')">@csrf @method('DELETE')<button class="rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus Template</button></form></div>
            @else
                <p class="rounded-xl bg-[#F5F7FA] px-4 py-3 text-sm text-slate-600">Template belum disediakan.</p>
            @endif
            <form method="POST" action="{{ route('kategori-dokumen.template.update', $kategoriDokumen) }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">@csrf @method('PUT')<div class="min-w-0 flex-1"><label for="template" class="mb-1 block text-sm font-medium text-slate-600">{{ $kategoriDokumen->template_path ? 'Ganti template' : 'Unggah template' }}</label><input id="template" name="template" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.dwg,.dxf,.png,.jpg,.jpeg,.zip,.rar,.skp,.ifc" class="block w-full rounded-xl border border-slate-300 p-2 text-sm"></div><button class="rounded-xl bg-[#142D50] px-4 py-2.5 text-sm font-semibold text-white">Simpan Template</button></form>
        </section>
        @else
        <p class="mx-auto mt-6 max-w-2xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Unggah template tersedia setelah migration template dokumen diterapkan.</p>
        @endif
    </div>
</x-app-layout>
