<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode "Masuk sebagai akun ini" (HRD) - hanya lihat
    |--------------------------------------------------------------------------
    | true  (default): selama HRD masuk sebagai akun lain, SEMUA aksi yang
    |       mengubah data (POST/PUT/PATCH/DELETE) ditolak. HRD hanya bisa
    |       melihat aplikasi persis seperti yang dilihat orangnya.
    | false: HRD boleh mengubah data atas nama akun itu (isi form, ubah
    |        data, dst). Setiap aksi ditandai "oleh HRD ..." di Audit Log.
    |        Tetap DITOLAK walau false, karena selalu berisiko:
    |          - membubuhkan tanda tangan akun itu (tanggapan, penilaian,
    |            persetujuan) dan mengganti tanda tangan tersimpannya;
    |          - mendaftarkan perangkat notifikasi (browser HRD akan jadi
    |            penerima push akun itu).
    |
    | Ubah lewat .env: IMPERSONATE_READONLY=false
    */
    'readonly' => env('IMPERSONATE_READONLY', false),

];
