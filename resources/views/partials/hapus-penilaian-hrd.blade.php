{{--
    Tombol "Hapus Penilaian" di kartu penilaian halaman detail HRD
    (resources/views/admin/detail.blade.php). Menghapus satu penilaian untuk
    tahun yang sedang dilihat - lihat HrdController::destroyEvaluation().

    Props:
    - $employee (App\Models\User)  pegawai/pejabat yang dinilai
    - $tahun    (int|null)         tahun penilaian yang sedang dilihat
    - $jenis    (string)           penilai | atasan | atasan-pejabat | atasan-penilai
    - $label    (string)           nama penilaian untuk teks konfirmasi
--}}
@php
    $pesan = 'Hapus ' . $label . ' ' . $employee->name . ' untuk tahun ' . $tahun . "?\n\n"
        . 'Skor, catatan, file bukti, tanda tangan, dan tanggapan yang terkait akan ikut terhapus '
        . 'dan TIDAK bisa dikembalikan.';
@endphp

<form method="POST"
      action="{{ route('admin.employee.evaluation.destroy', ['id' => $employee->id, 'jenis' => $jenis, 'tahun' => $tahun]) }}"
      onsubmit="return confirm({{ \Illuminate\Support\Js::from($pesan) }});"
      style="margin-top:16px;padding-top:12px;border-top:1px solid #f1f5f9;text-align:right;">
    @csrf
    @method('DELETE')
    <button type="submit"
            style="background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-radius:10px;padding:8px 14px;font-size:13px;cursor:pointer;">
        &#128465; Hapus {{ $label }}
    </button>
</form>
