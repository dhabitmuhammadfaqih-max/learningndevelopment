<x-dashboard-layout title="Ringkasan Penilaian {{ $employee->name }}">

    {{--
        Ringkasan SELURUH penilaian satu pegawai untuk Penilai (read-only).
        Data dari OfficialController::summary(). Form untuk memberi/mengubah
        penilaian tetap di halaman official.employee (official/evaluate.blade.php).
    --}}
    @php
        $nilaiPenilai = $evaluations->firstWhere('official_id', $employee->supervisor_id);

        $korelasiSudah  = $peerFeedbacks->count();
        $korelasiOk     = $employee->is_spg || $korelasiSudah >= $minKorelasi;
        $atasanOk       = ! empty($atasanFeedback) || $atasanFeedbackDitutup || $employee->tanggapanAtasanManual();
        $pegawaiMenanggapi = $nilaiPenilai && ! empty($nilaiPenilai->employee_response);
        $hrdTtd         = $nilaiPenilai && ! empty($nilaiPenilai->hrd_signature);

        // [label, status: ok|todo|na, keterangan]
        $progress = [
            ['Data kehadiran diisi HRD', $employee->kehadiranSudahDiisiHrd() ? 'ok' : 'todo', null],
            ['Tanggapan korelasi', $korelasiOk ? 'ok' : 'todo',
                $korelasiSudah . ' masuk' . (($employee->is_spg || $minKorelasi === 0) ? ' (opsional)' : ' dari minimal ' . $minKorelasi)],
            ['Penilaian dari Penilai', $nilaiPenilai ? 'ok' : 'todo', $nilaiPenilai ? 'Nilai akhir ' . $nilaiPenilai->score . '/100' : null],
            ['Tanggapan Atasan Penilai', $atasanOk ? 'ok' : 'todo',
                $atasanFeedbackDitutup ? 'Sudah menanggapi (isinya ditutup dari Penilai)'
                    : (! $atasanFeedback && $employee->tanggapanAtasanManual() ? 'Dinilai manual di luar aplikasi' : null)],
            ['Tanggapan pegawai atas penilaiannya', ! $nilaiPenilai ? 'na' : ($pegawaiMenanggapi ? 'ok' : 'todo'),
                ! $nilaiPenilai ? 'Belum berlaku - menunggu penilaian' : null],
            ['Checklist pertemuan - pegawai', $employee->pegawaiSudahKonfirmasiPertemuan($tahun) ? 'ok' : 'todo', null],
            ['Checklist pertemuan - penilai', $employee->penilaiSudahKonfirmasiPertemuan($tahun) ? 'ok' : 'todo', null],
            ['Tanda tangan HRD', ! $nilaiPenilai ? 'na' : ($hrdTtd ? 'ok' : 'todo'),
                ! $nilaiPenilai ? 'Belum berlaku - menunggu penilaian' : null],
        ];

        $tanda = ['ok' => ['✓', 'text-emerald-600'], 'todo' => ['✗', 'text-rose-500'], 'na' => ['–', 'text-slate-400']];
    @endphp

    <div class="flex items-center justify-between gap-3 mb-5 print:hidden">
        <a href="{{ ($sebagaiAtasan ?? false) ? route('official.dashboard') : route('official.employee', $employee->id) }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-slate-800 transition">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
            {{ ($sebagaiAtasan ?? false) ? 'Kembali ke Dashboard' : 'Kembali ke Penilaian' }}
        </a>
        <button type="button" onclick="window.print()"
                class="text-sm font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl px-4 py-2 hover:bg-slate-50 transition">
            Cetak
        </button>
    </div>

    <div class="space-y-6">

        {{-- Header --}}
        <div class="rounded-3xl bg-slate-900 text-white px-6 py-6">
            <p class="text-xs uppercase tracking-wide text-slate-400">Ringkasan Penilaian &middot; Tahun {{ $tahun }}</p>
            <h2 class="text-2xl font-extrabold mt-1">{{ $employee->name }}</h2>
            <p class="text-sm text-slate-300 mt-1">
                {{ $employee->jabatan ?? '-' }}
                @if ($employee->unit_kerja) &middot; {{ $employee->unit_kerja }} @endif
            </p>
        </div>

        {{-- Progres --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Progres Penilaian</h3>
            <ul class="divide-y divide-slate-100">
                @foreach ($progress as [$label, $status, $ket])
                    <li class="flex items-start gap-3 py-2.5 text-sm">
                        <span class="font-bold {{ $tanda[$status][1] }}">{{ $tanda[$status][0] }}</span>
                        <span class="flex-1 text-slate-700">
                            {{ $label }}
                            @if ($ket)<span class="block text-xs text-slate-400">{{ $ket }}</span>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Kehadiran --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800 mb-5">Data Kehadiran &amp; Kontrak</h3>
            @if ($employee->kehadiranSudahDiisiHrd())
                @include('partials.kehadiran-fields', ['kehadiranUser' => $employee])
            @else
                <p class="text-sm text-slate-400">HRD belum mengisi data kehadiran.</p>
            @endif
        </div>

        {{-- Korelasi --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
            <h3 class="text-lg font-bold text-slate-800">Tanggapan Korelasi</h3>
            <p class="text-xs text-slate-400 mt-1 mb-5">
                {{ $korelasiSudah }} tanggapan masuk dari {{ $korelasiStatus->count() }} orang yang ditunjuk
                @unless ($employee->is_spg || $minKorelasi === 0) (minimal {{ $minKorelasi }}) @endunless
            </p>

            @forelse ($peerFeedbacks as $feedback)
                <div class="rounded-2xl border border-slate-100 bg-slate-50/60 p-4 mb-3 last:mb-0">
                    <p class="font-semibold text-slate-800 text-sm">{{ $feedback->reviewer->name ?? '-' }}</p>
                    <p class="text-sm text-slate-600 mt-1.5 leading-relaxed">{{ $feedback->feedback }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada tanggapan.</p>
            @endforelse

            @php $belum = $korelasiStatus->where('sudah', false); @endphp
            @if ($belum->isNotEmpty())
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mt-5 mb-1">Belum menanggapi</p>
                <p class="text-sm text-slate-600">{{ $belum->map(fn ($r) => $r['reviewer']->name)->implode(', ') }}</p>
            @endif
        </div>

        {{-- Penilaian --}}
        @forelse ($evaluations as $evaluation)
            @php
                $notes = $evaluation->notes->keyBy('aspek');
                $milikPenilai = (int) $evaluation->official_id === (int) $employee->supervisor_id;
            @endphp
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-lg font-bold text-slate-800">
                    Penilaian {{ $milikPenilai ? 'dari Penilai' : 'dari Penilai Lain' }}
                </h3>
                <p class="text-xs text-slate-400 mt-1 mb-4">
                    Oleh {{ $evaluation->official->name ?? '-' }} &middot; {{ optional($evaluation->updated_at)->format('d M Y') }}
                </p>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-400 text-xs">
                                <th class="pb-2 font-medium">Komponen</th>
                                <th class="pb-2 font-medium">Bobot</th>
                                <th class="pb-2 font-medium">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (\App\Models\Evaluation::WEIGHTS as $key => $bobot)
                                <tr>
                                    <td class="py-2 align-top">
                                        <p class="font-medium text-slate-700">{{ \App\Models\Evaluation::LABELS[$key] }}</p>
                                        @include('partials.catatan-aspek', ['note' => $notes[$key] ?? null, 'fileRoute' => 'evaluation.note.file'])
                                    </td>
                                    <td class="py-2 text-slate-400 whitespace-nowrap">{{ rtrim(rtrim(number_format($bobot, 1), '0'), '.') }}%</td>
                                    <td class="py-2 text-slate-700">{{ \App\Models\Evaluation::skorDenganMutu($evaluation->$key) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 rounded-2xl bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
                    <span class="text-sm text-slate-300">Nilai Akhir</span>
                    <span class="text-2xl font-extrabold">{{ $evaluation->score }}<span class="text-sm font-medium text-slate-400">/100</span></span>
                </div>

                @if ($evaluation->feedback)
                    <div class="mt-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Tanggapan Penilai</p>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $evaluation->feedback }}</p>
                    </div>
                @endif

                @if ($evaluation->teguran)
                    <div class="mt-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Teguran</p>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $evaluation->teguran }}</p>
                    </div>
                @endif

                <div class="mt-4">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Rekomendasi</p>
                    <p class="text-sm text-slate-600">{{ $evaluation->recommendationLabel() }}</p>
                    @if ($evaluation->kenaikan_gaji_amount)
                        <p class="text-sm text-slate-600 mt-1">Nominal Kenaikan Gaji: Rp {{ number_format($evaluation->kenaikan_gaji_amount, 0, ',', '.') }}</p>
                    @endif
                </div>

                @if ($milikPenilai)
                    <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wide mb-1">Tanggapan Pegawai</p>
                        @if ($evaluation->employee_response)
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $evaluation->employee_response }}</p>
                            <p class="text-xs text-slate-400 mt-1">Dikirim {{ optional($evaluation->employee_response_at)->translatedFormat('d M Y H:i') }}</p>
                        @else
                            <p class="text-sm text-slate-400">Pegawai belum menanggapi.</p>
                        @endif
                        <p class="text-xs text-slate-400 mt-2">
                            Tanda tangan HRD:
                            {{ $evaluation->hrd_signature ? 'sudah (' . optional($evaluation->hrd_signed_at)->format('d M Y') . ')' : 'belum' }}
                        </p>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-lg font-bold text-slate-800 mb-2">Penilaian</h3>
                <p class="text-sm text-slate-400">Belum ada penilaian untuk tahun {{ $tahun }}.</p>
            </div>
        @endforelse

        {{-- Atasan Penilai --}}
        @if (! empty($atasanFeedback))
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sm:p-7">
                <h3 class="text-lg font-bold text-slate-800">Tanggapan Atasan Penilai</h3>
                <p class="text-xs text-slate-400 mt-1 mb-4">
                    Oleh {{ $atasanFeedback->supervisor->name ?? '-' }} &middot; {{ optional($atasanFeedback->updated_at)->format('d M Y') }}
                </p>
                @if ($atasanFeedback->feedback)
                    <p class="text-sm text-slate-600 bg-slate-50 rounded-xl px-4 py-3 leading-relaxed">{{ $atasanFeedback->feedback }}</p>
                @endif
                <div class="mt-4 space-y-2 text-sm text-slate-600">
                    <p><span class="font-semibold text-slate-700">Rekomendasi:</span> {{ $atasanFeedback->recommendationLabel() }}</p>
                    @if ($atasanFeedback->kenaikan_gaji_amount)
                        <p><span class="font-semibold text-slate-700">Nominal Kenaikan Gaji:</span> Rp {{ number_format($atasanFeedback->kenaikan_gaji_amount, 0, ',', '.') }}</p>
                    @endif
                </div>
            </div>
        @elseif ($atasanFeedbackDitutup)
            <div class="rounded-2xl bg-slate-50 border border-slate-200 text-slate-500 px-5 py-4 text-sm">
                Atasan Penilai sudah menanggapi, tetapi tanggapan dan rekomendasinya ditutup dan tidak ditampilkan kepada Penilai.
            </div>
        @endif

    </div>
</x-dashboard-layout>
