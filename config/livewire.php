<?php

return [
    // Teks berformat di dalam blok halaman (daftar, tabel) bersarang lebih dalam dari batas bawaan 10.
    'payload' => [
        'max_size' => 1024 * 1024,   // 1MB - maximum request payload size in bytes
        'max_nesting_depth' => 40,   // Maximum depth of dot-notation property paths
        'max_calls' => 50,           // Maximum method calls per request
        'max_components' => 200,     // Maximum components per batch request
    ],
];
