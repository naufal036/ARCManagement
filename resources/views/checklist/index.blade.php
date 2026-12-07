<x-app-layout>
    <div class="space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-project-identity-header :proyek="$proyek" active-tab="schedule" />
        <section>
            <p class="arc-eyebrow">Jadwal kegiatan</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#142D50]">Checklist Pekerjaan Terjadwal</h1>
        </section>
        @include('checklist._manager')
    </div>
</x-app-layout>
