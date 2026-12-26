<?php

return [
    'owner_guide_video_version' => env('OWNER_GUIDE_VIDEO_VERSION', '2'),

    'seed' => [
        'super_admin_email' => env('SUPER_ADMIN_EMAIL', 'admin@myreservation.space'),
        'super_admin_password' => env('SUPER_ADMIN_INITIAL_PASSWORD'),
        'pilot_owner_password' => env('PILOT_OWNER_INITIAL_PASSWORD'),
    ],
];
