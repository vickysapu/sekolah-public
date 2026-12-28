<?php

return [
    'roles' => [
        'admin' => ['masterdata.manage', 
            'accounts.view', 'accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage', 'permissions.manage', 'academic.view', 'academic.manage', 'library.view', 'library.manage',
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
        'employee' => ['notifications.view', 'support.view', 'data.request'],
        'parent' => ['parent.portal', 'notifications.view', 'support.view'],
    ],

    'optional' => [
        'teacher' => ['academic.view', 'support.manage'],
    ],

    'sensitive' => ['accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage', 'permissions.manage'],
];
