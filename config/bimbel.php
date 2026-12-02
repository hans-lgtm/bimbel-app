<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Institution Identity & Branding
    |--------------------------------------------------------------------------
    |
    | Configure your tutoring/course center details here. These values are
    | displayed across the application layout and all printable documents
    | (Tuition Receipts, Student ID Cards, and Graduation Certificates).
    |
    */
    'name' => env('BIMBEL_NAME', 'LBB Cendekia Nusantara'),
    'tagline' => env('BIMBEL_TAGLINE', 'Pusat Bimbingan Belajar & Kursus Terpadu'),
    'address' => env('BIMBEL_ADDRESS', 'Jl. Pendidikan Raya No. 45, Kebayoran Baru, Jakarta Selatan'),
    'phone' => env('BIMBEL_PHONE', '(021) 789-4561'),
    'email' => env('BIMBEL_EMAIL', 'admin@cendekianusantara.id'),
    'city' => env('BIMBEL_CITY', 'Jakarta'),
    'director_name' => env('BIMBEL_DIRECTOR', 'Drs. Hendra Wijaya, M.Pd.'),
    'student_email_domain' => env('BIMBEL_STUDENT_EMAIL_DOMAIN', 'student.local'),
];
