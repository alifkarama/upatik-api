<?php

return [
    // Disk untuk semua file upload. Produksi: s3 (MinIO). Lokal tanpa MinIO: public.
    'disk' => env('UPLOAD_DISK', 's3'),

    // Batas ukuran (KB) dan tipe file.
    'gambar' => ['max' => 2048, 'mimes' => 'jpg,jpeg,png,webp,svg'],
    'dokumen' => ['max' => 20480, 'mimes' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip'],
];
