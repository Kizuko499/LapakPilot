<?php

return [
    /*
    | Kunci VAPID opsional dari env server. Bila kosong, server membuat
    | pasangan kunci sendiri per instalasi dan menyimpan private key
    | terenkripsi di database. Nilai env tidak pernah ditampilkan di UI.
    | Format env: public base64url titik P-256, private base64url skalar.
    */
    'public_key' => trim((string) env('VAPID_PUBLIC_KEY', '')),
    'private_key' => trim((string) env('VAPID_PRIVATE_KEY', '')),
    // Subjek VAPID: mailto: atau URL https kontak pengelola instalasi.
    'subject' => trim((string) env('VAPID_SUBJECT', '')),
];
