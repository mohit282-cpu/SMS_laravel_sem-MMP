<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Locked-Down Production DomPDF Configuration
    |--------------------------------------------------------------------------
    | Keeps PDF rendering self-contained: disables remote fetches, inline PHP,
    | and JS execution, locks chroot to the application base path, and uses
    | writable storage directories for font caches.
    */
    'show_warnings' => false,
    'public_path' => null,
    'convert_entities' => true,

    'options' => [
        'font_dir' => storage_path('fonts'),
        'font_cache' => storage_path('fonts'),
        'temp_dir' => sys_get_temp_dir(),
        'chroot' => realpath(base_path()),
        'allowed_protocols' => [
            'file://' => ['rules' => []],
            'data://' => ['rules' => []],
        ],
        'log_output_file' => null,
        'enable_font_subsetting' => true,
        'pdf_backend' => 'CPDF',
        'default_media_type' => 'screen',
        'default_paper_size' => 'a4',
        'default_paper_orientation' => 'portrait',
        'default_font' => 'DejaVu Sans',
        'dpi' => 96,
        'enable_php' => false,
        'enable_javascript' => false,
        'enable_remote' => false,
        'font_height_ratio' => 1.1,
        'enable_html5_parser' => true,
    ],
];
