@php
    $plans = $evaluation?->workPlansArray() ?? [];
    if ($plans === []) {
        $plans = [['plan' => '', 'realization' => '']];
    }
    $rows = collect($plans)->map(fn ($row) => ['plan' => $row['plan'], 'realization' => $row['realization']])->values()->all();
@endphp

<x-dashboard-layout title="Form Evaluasi Pelatihan">
    <div class="learning-ui">
    <div class="mx-auto max-w-5xl space-y-5">
        <a href="{{ route('learning.evaluations.index') }}" class="text-sm font-semibold text-blue-600">← Kembali ke Evaluasi Pelatihan</a>

        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        {{-- Kop dokumen --}}
        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-[160px_1fr_220px] sm:items-center">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/dagsapLogo.png') }}" alt="Logo PT. Dagsap Endura Eatore" class="h-14 w-auto">
                    <p class="text-[11px] font-bold uppercase leading-tight text-slate-600">PT. Dagsap<br>Endura Eatore</p>
                </div>
                <h1 class="text-center text-xl font-extrabold uppercase tracking-wide text-slate-900">Form<br>Evaluasi Pelatihan</h1>
                <dl class="space-y-1 text-xs text-slate-600">
                    <div class="flex justify-between gap-2"><dt>Nomor Dokumen</dt><dd class="font-semibold">: FRM.HRD.01.13</dd></div>
                    <div class="flex justify-between gap-2"><dt>Revisi</dt><dd class="font-semibold">: 00</dd></div>
                    <div class="flex justify-between gap-2"><dt>Tanggal Efektif</dt><dd class="font-semibold">: 06 Mei 2013</dd></div>
                    <div class="flex justify-between gap-2"><dt>Halaman</dt><dd class="font-semibold">: 1 dari 1</dd></div>
                </dl>
            </div>
        </section>

        {{-- Identitas (otomatis, tidak bisa diedit) --}}
        <section class="rounded-3xl bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-400">Identitas</h2>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                @foreach ([
                    'Nama' => auth()->user()->name,
                    'Jabatan' => auth()->user()->jabatan ?: '-',
                    'Dept.' => auth()->user()->unit_kerja ?: '-',
                    'NIK' => auth()->user()->nik ?: '-',
                    'Training' => $training->title,
                    'Tanggal' => optional($training->start_date)->format('d/m/Y'),
                ] as $label => $value)
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <dt class="text-[11px] uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                        <dd class="mt-1 font-semibold text-slate-800">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <form method="POST" action="{{ route('learning.evaluations.store', $training) }}" class="space-y-5"
              x-data="{
                  rows: @js($rows),
                  add() { if (this.rows.length < 10) this.rows.push({ plan: '', realization: '' }) },
                  remove(index) { if (this.rows.length > 1) this.rows.splice(index, 1) }
              }">
            @csrf

            <section class="rounded-3xl bg-white p-6 shadow-sm">
                <h2 class="border-b-2 border-emerald-700 pb-2 text-sm font-extrabold uppercase tracking-wide text-slate-800">Tujuan Pelatihan</h2>
                <textarea name="training_goal" rows="4" maxlength="5000" required @disabled(! $canEdit)
                          class="mt-4 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50">{{ old('training_goal', $evaluation->training_goal ?? '') }}</textarea>
                @error('training_goal')<p class="mt-2 text-sm font-semibold text-red-700">Tujuan pelatihan wajib diisi.</p>@enderror
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-sm">
                <h2 class="border-b-2 border-emerald-700 pb-2 text-sm font-extrabold uppercase tracking-wide text-slate-800">
                    Rencana Kerja Setelah Mengikuti Pelatihan
                </h2>
                <p class="mt-2 text-xs text-slate-500">Minimal 1 baris, maksimal 10 baris. Target realisasi terisi otomatis dan tidak dapat diubah.</p>
                @error('work_plans')<p class="mt-2 text-sm font-semibold text-red-700">Isi minimal satu rencana kerja.</p>@enderror
                @error('work_plans.*.plan')<p class="mt-2 text-sm font-semibold text-red-700">Setiap baris rencana kerja wajib diisi.</p>@enderror

                {{-- Desktop: tabel --}}
                <div class="mt-4 hidden overflow-x-auto md:block">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-emerald-700 text-left text-xs uppercase tracking-wide text-white">
                                <th class="w-12 px-3 py-2">No</th>
                                <th class="px-3 py-2">Rencana Kerja</th>
                                <th class="w-32 px-3 py-2">Target Realisasi</th>
                                <th class="w-48 px-3 py-2">Realisasi (atasan)</th>
                                @if ($canEdit)
                                    <th class="w-20 px-3 py-2"><span class="sr-only">Aksi</span></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in rows" :key="index">
                                <tr class="border-b border-slate-100 align-top">
                                    <td class="px-3 py-3 font-semibold text-slate-500" x-text="index + 1"></td>
                                    <td class="px-3 py-3">
                                        <textarea :name="`work_plans[${index}][plan]`" x-model="row.plan" rows="2" maxlength="1000" required @disabled(! $canEdit)
                                                  class="w-full rounded-lg border-slate-200 text-sm disabled:bg-slate-50"></textarea>
                                    </td>
                                    <td class="px-3 py-3 text-slate-700">
                                        <span x-show="row.plan.trim().length > 0">{{ optional($dueDate)->format('d/m/Y') }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-slate-500">
                                        <p x-show="!row.realization" class="text-xs italic">Diisi atasan</p>
                                        <p x-show="row.realization" x-text="row.realization" class="whitespace-pre-line text-xs"></p>
                                    </td>
                                    @if ($canEdit)
                                        <td class="px-3 py-3 text-right">
                                            <button type="button" @click="remove(index)" x-show="rows.length > 1"
                                                    class="text-xs font-semibold text-red-600">Hapus</button>
                                        </td>
                                    @endif
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile: kartu per baris --}}
                <div class="mt-4 space-y-3 md:hidden">
                    <template x-for="(row, index) in rows" :key="'m' + index">
                        <div class="rounded-2xl border border-slate-200 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wide text-slate-400">Baris <span x-text="index + 1"></span></span>
                                @if ($canEdit)
                                    <button type="button" @click="remove(index)" class="text-xs font-semibold text-red-600" x-show="rows.length > 1">Hapus</button>
                                @endif
                            </div>
                            <label class="mt-3 block text-xs font-semibold text-slate-500">Rencana Kerja</label>
                            <textarea :name="`work_plans[${index}][plan]`" x-model="row.plan" rows="3" maxlength="1000" required @disabled(! $canEdit)
                                      class="mt-1 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50"></textarea>
                            <p class="mt-3 text-xs text-slate-500" x-show="row.plan.trim().length > 0">Target realisasi: <span class="font-semibold text-slate-700">{{ optional($dueDate)->format('d/m/Y') }}</span></p>
                            <p class="mt-1 text-xs text-slate-500">Realisasi atasan: <span x-text="row.realization || 'diisi atasan'"></span></p>
                        </div>
                    </template>
                </div>

                @if ($canEdit)
                    <button type="button" @click="add()" x-show="rows.length < 10"
                            class="mt-4 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">+ Tambah baris</button>
                @endif
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-sm">
                <div class="grid gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h2 class="border-b-2 border-emerald-700 pb-2 text-xs font-extrabold uppercase tracking-wide text-slate-800">Keterangan</h2>
                        <p class="mt-3 text-xs leading-5 text-slate-600">
                            Note: Evaluasi pelatihan ini harus dikembalikan ke HRD Dept. setelah mendapat hasil evaluasi dari pimpinan masing-masing, selambat-lambatnya tanggal:
                            <strong class="text-slate-900">{{ optional($dueDate)->format('d/m/Y') ?: '-' }}</strong>
                        </p>
                        <p class="mt-2 text-[11px] italic text-slate-400">Tanggal ini dihitung otomatis 6 bulan setelah pelatihan dan tidak dapat diubah.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <h2 class="border-b-2 border-emerald-700 pb-2 text-xs font-extrabold uppercase tracking-wide text-slate-800">Ide Kreatif</h2>
                        <textarea name="creative_idea" rows="4" maxlength="5000" @disabled(! $canEdit)
                                  class="mt-3 w-full rounded-xl border-slate-200 text-sm disabled:bg-slate-50">{{ old('creative_idea', $evaluation->creative_idea ?? '') }}</textarea>
                    </div>
                </div>
            </section>

            @if ($canEdit)
                <div class="flex flex-wrap items-center gap-3">
                    <button class="rounded-full bg-blue-600 px-6 py-3 text-sm font-bold text-white"
                            onclick="return confirm('Kirim form evaluasi? Setelah dikirim, form tidak dapat diubah kecuali dibuka kembali oleh HRD.')">
                        Kirim form evaluasi
                    </button>
                    <p class="text-xs text-slate-500">Form terkunci setelah dikirim.</p>
                </div>
            @else
                <div class="rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Form sudah dikirim pada {{ $evaluation?->participant_submitted_at?->format('d/m/Y H:i') }} dan tidak dapat diubah. Hubungi HRD bila perlu perbaikan.
                </div>
            @endif
        </form>
    </div>
</div>
</x-dashboard-layout>
