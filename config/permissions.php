<?php

return [
    'roles' => [
        'admin' => [
            'accounts.view', 'accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage'
        ],
        'teacher' => [],
        'student' => [],
        'parent' => [],
    ],

    'sensitive' => ['accounts.manage', 'accounts.import', 'audit.view', 'school.settings', 'members.edit', 'guardians.manage'],
];