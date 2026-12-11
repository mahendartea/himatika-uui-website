<?php

return [
    'groups' => [
        'public' => [
            'welcome',
            'sitemap',
            'public.*',
            'login',
            'logout',
            'sanctum.csrf-cookie',
        ],
        'superadmin' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'superadmin.*',
        ],
        'kahim' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'kahim.*',
        ],
        'wakahim' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'wakahim.*',
        ],
        'sekben' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'sekben.*',
        ],
        'kadiv' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'kadiv.*',
        ],
        'anggota' => [
            'welcome',
            'public.*',
            'logout',
            'password.force.*',
            'profile.photo.*',
            'anggota.*',
        ],
    ],
];