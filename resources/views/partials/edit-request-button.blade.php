{{--
    Tombol "Ajukan Perubahan" (perlu persetujuan HRD) di halaman penilaian
    satu pegawai/pejabat. Hanya tampil untuk pemilik tanggapan tahun
    berjalan - lihat App\Models\EvaluationEditRequest::resolveTarget().

    Props:
    - $editType    : penilai_pegawai | atasan_pegawai | penilai_pejabat | atasan_pejabat
    - $editSubject : App\Models\User yang dinilai
--}}
@php
    $editTarget = \App\Models\EvaluationEditRequest::resolveTarget($editType, (int) $editSubject->id, (int) auth()->id());
    $editPending = $editTarget ? \App\Models\EvaluationEditRequest::pendingFor($editType, $editTarget->id) : null;
@endphp

@if ($editTarget)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
        <p class="text-sm text-slate-600">
            @if ($editPending)
                Permintaan perubahan Anda <strong>menunggu persetujuan HRD</strong>.
            @else
                Perlu mengganti {{ strtolower(\App\Models\EvaluationEditRequest::TYPES[$editType]['label']) }} ini?
                Perubahan baru berlaku setelah disetujui HRD.
            @endif
        </p>
        <a href="{{ route('edit-requests.create', [$editType, $editSubject->id]) }}"
           class="shrink-0 rounded-xl border border-blue-200 text-blue-600 text-sm font-semibold px-4 py-2 hover:bg-blue-50 transition">
            {{ $editPending ? 'Lihat Permintaan' : 'Edit (Ajukan ke HRD)' }}
        </a>
    </div>
@endif
