<?php

return [
    'role_groups' => [
        'administrators' => ['Admin', 'Direktur'],
        'professional' => ['Admin', 'Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Staff Administrasi'],
        'supervision' => ['Admin', 'Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Staff Administrasi', 'Pengawas Lapangan'],
        'known' => ['Admin', 'Direktur', 'Manager', 'Staf Teknis', 'Staff Teknik', 'Staff Teknis', 'Staff Administrasi', 'Pengawas Lapangan'],
    ],
    'project_selection_targets' => [
        'rab' => 'professional',
        'rekapitulasi' => 'professional',
        'jadwal-kegiatan' => 'known',
        'progress-perencanaan' => 'professional',
        'dokumen' => 'professional',
        'laporan-pengawasan' => 'supervision',
        'progress-pengawasan' => 'supervision',
        'foto-dokumentasi' => 'supervision',
    ],
    'route_access' => [
        'users.*' => 'administrators',
        'settings.index' => 'administrators',
        'settings.update' => 'administrators',
        'klien.*' => 'professional',
        'jenis-pekerjaan.*' => 'professional',
        'contract.*' => 'professional',
        'project-rab.*' => 'professional',
        'project-schedule.*' => 'supervision',
        'kurva-s.*' => 'professional',
        'project-task.*' => 'professional',
        'dokumen-proyek.*' => 'supervision',
        'project-document-template.*' => 'supervision',
        'kategori-dokumen.*' => 'professional',
        'laporan-arsip-dokumen.*' => 'professional',
        'project-recap.*' => 'professional',
    ],
    'primary' => [
        ['label' => 'Beranda', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'M3 3h7v7H3z M14 3h7v7h-7z M14 14h7v7h-7z M3 14h7v7H3z', 'access' => 'known'],
        ['label' => 'Proyek', 'route' => 'proyek.index', 'active' => 'proyek.*', 'icon' => 'M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z', 'access' => 'known'],
        ['label' => 'Klien', 'route' => 'klien.index', 'active' => 'klien.*', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M20 8v6 M23 11h-6', 'access' => 'professional'],
        ['label' => 'Kontrak', 'route' => 'contract.index', 'active' => 'contract.*', 'icon' => 'M6 3h9l3 3v15H6z M15 3v4h4 M9 12h6 M9 16h6', 'access' => 'professional'],
        ['label' => 'Jenis Pekerjaan', 'route' => 'jenis-pekerjaan.index', 'active' => 'jenis-pekerjaan.*', 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h5', 'access' => 'professional'],
        ['label' => 'Tim & Penugasan Proyek', 'route' => 'project-assignment.index', 'active' => 'project-assignment.*', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M17 11h4 M19 9v4', 'access' => 'known'],
    ],
    'groups' => [
        'planning' => [
            'label' => 'Perencanaan',
            'items' => [
                ['label' => 'RAB', 'route' => 'project-selection.index', 'parameters' => ['target' => 'rab'], 'active' => ['project-rab.*', 'project-selection.index:rab'], 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h5', 'access' => 'professional'],
                ['label' => 'Rekapitulasi', 'route' => 'project-recap.index', 'active' => ['project-recap.*'], 'icon' => 'M3 3v18h18 M7 15l4-5 4 3 5-7', 'access' => 'professional'],
                ['label' => 'Kurva S', 'route' => 'project-selection.index', 'parameters' => ['target' => 'progress-perencanaan'], 'active' => ['progress-proyek.*', 'project-selection.index:progress-perencanaan'], 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7', 'access' => 'professional'],
                ['label' => 'Dokumen', 'route' => 'project-selection.index', 'parameters' => ['target' => 'dokumen'], 'active' => ['dokumen-proyek.*', 'project-selection.index:dokumen'], 'icon' => 'M6 3h8l4 4v14H6z M14 3v5h5 M9 13h6 M9 17h4', 'access' => 'professional'],
            ],
        ],
        'schedule' => [
            'label' => 'Jadwal Kegiatan',
            'standalone' => true,
            'items' => [
                ['label' => 'Jadwal Kegiatan', 'route' => 'project-selection.index', 'parameters' => ['target' => 'jadwal-kegiatan'], 'active' => ['project-schedule.*', 'project-selection.index:jadwal-kegiatan'], 'icon' => 'M4 5h16v15H4z M8 3v4 M16 3v4 M4 10h16', 'access' => 'known'],
            ],
        ],
        'supervision' => [
            'label' => 'Pengawasan',
            'items' => [
                ['label' => 'Laporan Pengawasan', 'route' => 'project-selection.index', 'parameters' => ['target' => 'laporan-pengawasan'], 'active' => ['laporan-pengawasan.*', 'project-selection.index:laporan-pengawasan'], 'icon' => 'M5 4h14v16H5z M8 8h8 M8 12h8 M8 16h5', 'access' => 'supervision'],
                ['label' => 'Progress', 'route' => 'project-selection.index', 'parameters' => ['target' => 'progress-pengawasan'], 'active' => ['project-selection.index:progress-pengawasan'], 'icon' => 'M3 3v18h18 M7 14l4-4 4 3 6-7', 'access' => 'supervision'],
                ['label' => 'Foto Dokumentasi', 'route' => 'project-selection.index', 'parameters' => ['target' => 'foto-dokumentasi'], 'active' => ['weekly-documentation.*', 'project-selection.index:foto-dokumentasi'], 'icon' => 'M4 5h16v14H4z M8 14l2-2 2 2 3-4 3 4 M8 9h.01', 'access' => 'supervision'],
            ],
        ],
    ],
    'secondary' => [
        ['label' => 'Laporan Arsip Dokumen', 'route' => 'laporan-arsip-dokumen.index', 'active' => 'laporan-arsip-dokumen.*', 'icon' => 'M4 4h16v16H4z M8 8h8 M8 12h5 M8 16h8', 'access' => 'professional'],
        ['label' => 'Pengaturan Sistem', 'route' => 'settings.index', 'active' => 'settings.*', 'icon' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M19 12h2 M3 12h2 M12 3v2 M12 19v2', 'access' => 'administrators'],
        ['label' => 'Manajemen Pengguna', 'route' => 'users.index', 'active' => 'users.*', 'icon' => 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2 M9 7a4 4 0 1 0-8 0 4 4 0 0 0 0 8 M23 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75', 'access' => 'administrators'],
        ['label' => 'Profil Pribadi', 'route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21a8 8 0 0 1 16 0', 'access' => 'known'],
    ],
];
