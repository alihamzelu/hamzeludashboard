<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Attachment limits for the Q&A section
    |--------------------------------------------------------------------------
    |
    | Remember that PHP and the web server have their own limits. For the
    | defaults below you need at least:
    |   upload_max_filesize = 10M
    |   post_max_size       = 60M   (max_files * file size + some headroom)
    |
    */

    'max_files' => (int) env('QUESTIONS_MAX_FILES', 5),

    // Per-file limit in kilobytes (10240 KB = 10 MB).
    'max_file_size_kb' => (int) env('QUESTIONS_MAX_FILE_SIZE_KB', 10240),

    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'csv',
        'zip',
    ],

    // Attachments are stored on a private disk and served through an
    // authorized route, never directly from /storage.
    'disk' => env('QUESTIONS_DISK', 'local'),

    'per_page' => 10,
];
