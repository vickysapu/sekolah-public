<?php

return [
    // Nilai awal role bawaan. Setelah role bawaan dibuat di database, admin sekolah yang menentukan.
    'roles' => [
        'admin' => [
            'accounts.view', 'accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage', 'roles.manage', 'academic.view', 'academic.manage', 'library.view', 'library.manage',
            'materials.view', 'materials.manage', 'assignments.view', 'assignments.manage', 'exams.view', 'exams.manage',
            'attendance.view', 'attendance.manage', 'grades.view', 'grades.manage', 'grades.correct', 'reports.view', 'reports.manage',
            'notifications.view', 'announcements.manage', 'support.view', 'support.manage', 'kb.manage', 'analytics.view',
        ],
        'teacher' => [
            'library.view', 'library.manage', 'materials.view', 'materials.manage', 'assignments.view', 'assignments.manage', 'exams.view', 'exams.manage',
            'attendance.view', 'attendance.manage', 'grades.view', 'grades.manage', 'reports.view', 'reports.manage',
            'notifications.view', 'announcements.manage', 'support.view', 'analytics.view',
        ],
        'student' => ['library.view', 'materials.view', 'assignments.view', 'assignments.submit', 'exams.view', 'exams.take', 'attendance.view', 'grades.view', 'reports.view', 'notifications.view', 'support.view'],
        'parent' => ['parent.portal', 'notifications.view', 'support.view'],
    ],

    // Hanya untuk murid/orang tua: datanya dibatasi ke diri sendiri atau anaknya.
    'self_service' => ['assignments.submit', 'exams.take', 'parent.portal'],

    'sensitive' => ['accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage', 'roles.manage'],

    'groups' => [
        'accounts' => 'Akun', 'members' => 'Profil anggota', 'roles' => 'Role & permission', 'audit' => 'Log audit',
        'school' => 'Pengaturan sekolah', 'guardians' => 'Wali murid', 'academic' => 'Struktur akademik',
        'library' => 'Perpustakaan', 'materials' => 'Materi', 'assignments' => 'Tugas', 'exams' => 'Ujian',
        'attendance' => 'Kehadiran', 'grades' => 'Nilai', 'reports' => 'Raport', 'notifications' => 'Notifikasi',
        'announcements' => 'Pengumuman', 'support' => 'Bantuan', 'kb' => 'Basis pengetahuan',
        'analytics' => 'Analitik', 'parent' => 'Portal orang tua',
    ],

    'actions' => [
        'view' => 'Melihat', 'manage' => 'Mengelola', 'import' => 'Mengimpor', 'edit' => 'Mengubah',
        'settings' => 'Mengubah', 'correct' => 'Mengoreksi', 'submit' => 'Mengumpulkan',
        'take' => 'Mengerjakan', 'portal' => 'Membuka',
    ],
];
