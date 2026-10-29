<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Storage;

/**
 * Dipakai oleh semua controller yang punya alur "tanda tangan" (feedback,
 * tanggapan pegawai, penilaian pejabat/atasan, pengesahan HRD, dsb).
 *
 * Sebelumnya tiap alur ini minta user menggambar tanda tangan baru lewat
 * canvas setiap kali submit. Sekarang tanda tangan cukup disimpan SEKALI
 * di akun user (lihat User::signature_path, diisi lewat
 * AccountSignatureController), dan setiap alur tanda tangan tinggal
 * menyalin file itu ke path baru khusus dokumen yang bersangkutan.
 *
 * Kenapa DISALIN (bukan cuma referensi path yang sama) ke file baru per
 * dokumen: supaya kalau suatu saat user memperbarui tanda tangan
 * akunnya, dokumen-dokumen yang SUDAH ditandatangani sebelumnya tidak
 * ikut berubah tampilannya - tetap jadi jejak audit yang sah untuk versi
 * dokumen saat itu ditandatangani.
 */
class AccountSignature
{
    /**
     * Salin tanda tangan akun milik $user ke path baru dengan prefix yang
     * diberikan (mis. "evaluation_response_123"). Return path barunya,
     * atau null kalau user belum punya tanda tangan tersimpan sama sekali
     * (seharusnya tidak terjadi karena modal wajib mengisi di awal, tapi
     * tetap dijaga di sini sebagai lapisan aman terakhir).
     */
    public static function copyFor(User $user, string $prefix): ?string
    {
        // Tanda tangan milik sebuah akun hanya boleh ditempelkan oleh
        // pemiliknya sendiri. Saat HRD sedang "masuk sebagai" akun itu
        // (lihat ImpersonationController), semua aksi yang membubuhkan
        // tanda tangan - tanggapan, penilaian, persetujuan - ditolak, walau
        // mode ubah data dinyalakan (IMPERSONATE_READONLY=false). Satu pintu
        // ini mencakup semua controller yang memakai copyFor().
        if (request()->hasSession() && request()->session()->has('impersonator_id')) {
            throw new HttpResponseException(
                redirect()->back()->with(
                    'impersonate_blocked',
                    'Tanda tangan hanya bisa dibubuhkan oleh pemilik akunnya. Aksi ini dibatalkan.'
                )
            );
        }

        if (! $user->hasSavedSignature()) {
            return null;
        }

        $newPath = 'signatures/' . $prefix . '_' . time() . '_' . $user->id . '_' . bin2hex(random_bytes(8)) . '.png';

        Storage::disk('private')->put(
            $newPath,
            Storage::disk('private')->get($user->signature_path)
        );

        return $newPath;
    }
}
