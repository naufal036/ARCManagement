<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-[#2563EB]">Tim & penugasan</p>
                <h2 class="text-2xl font-bold text-[#0A2342]">Ubah Penugasan Proyek</h2>
            </div>
            <a href="{{ route('project-assignment.show', $projectAssignment) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
        <div class="rounded-2xl border border-[#E3E8EF] bg-white p-6 shadow-sm">
            <form action="{{ route('project-assignment.update', $projectAssignment) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')
                @include('project-assignment.partials.form', ['assignment' => $projectAssignment])
                <div class="flex items-center justify-end gap-3 border-t border-[#F1F5F9] pt-5">
                    <a href="{{ route('project-assignment.show', $projectAssignment) }}" class="rounded-xl border border-[#D7E0EA] bg-white px-4 py-2.5 text-sm font-semibold text-[#43546A] transition hover:bg-[#F8FAFC]">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0A2342] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#123B63]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
