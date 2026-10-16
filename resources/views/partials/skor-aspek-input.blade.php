{{-- Pilih mutu (acuan); kolom skor muncul di dalam kotak mutu yang dipilih dan dibatasi ke rentangnya.
     Rentang tiap mutu diambil dari Evaluation::SCALE lewat Evaluation::mutuLevels().
     Yang disimpan hanya skor (field "$key"); mutu dibaca ulang dari skor.
     Variabel: $key (nama field), $bobot, $indikator (array 5..1 | null), $nilaiAwal (int | null). --}}
@php
    $mutuLevels = \App\Models\Evaluation::mutuLevels();
    $levelAwal  = (int) old("mutu_$key", \App\Models\Evaluation::mutuLevelDari($nilaiAwal));
@endphp

<div class="mt-3 grid gap-2">
    @foreach ($mutuLevels as $level => $mutu)
        @php $aktif = $levelAwal === $level; @endphp
        <label class="block cursor-pointer">
            <input type="radio"
                   name="mutu_{{ $key }}"
                   value="{{ $level }}"
                   class="peer sr-only"
                   data-mutu-radio
                   data-label="{{ $mutu['label'] }}"
                   @checked($aktif)
                   required>
            <div class="flex items-start gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 transition hover:bg-slate-50 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:ring-1 peer-checked:ring-blue-500 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-400">
                <span class="shrink-0 min-w-[3.5rem] h-8 px-2 rounded-lg bg-slate-100 text-slate-700 grid place-items-center text-xs font-bold">{{ $mutu['min'] }}-{{ $mutu['max'] }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-slate-700">{{ $mutu['label'] }}</span>
                    @if (filled($indikator[$level] ?? null))
                        <span class="block text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $indikator[$level] }}</span>
                    @endif

                    {{-- Kolom skor: hanya tampil di kotak mutu yang dipilih --}}
                    <span data-skor-wrap class="{{ $aktif ? 'flex' : 'hidden' }} flex-wrap items-center gap-2 mt-2.5">
                        <span class="text-xs font-semibold text-slate-500">Skor ({{ $mutu['min'] }}-{{ $mutu['max'] }}) <span class="text-red-500">*</span></span>
                        <input type="number"
                               name="{{ $key }}"
                               min="{{ $mutu['min'] }}" max="{{ $mutu['max'] }}" step="1" inputmode="numeric"
                               value="{{ $aktif ? $nilaiAwal : '' }}"
                               placeholder="{{ $mutu['min'] }}-{{ $mutu['max'] }}"
                               data-bobot="{{ $bobot }}"
                               data-label="{{ $mutu['label'] }}"
                               @required($aktif)
                               @disabled(! $aktif)
                               class="komponen-input w-28 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none">
                    </span>
                </span>
            </div>
        </label>
    @endforeach
</div>
@error($key)
    <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
@enderror

@once
    <script>
        // Memilih mutu memunculkan kolom skor di kotaknya, dibatasi ke rentang mutu itu (mis. Istimewa = 90-100).
        (function () {
            function cek(input) {
                const nilai = parseInt(input.value, 10);
                const min = parseInt(input.min, 10);
                const max = parseInt(input.max, 10);

                input.setCustomValidity(
                    input.value !== '' && (isNaN(nilai) || nilai < min || nilai > max)
                        ? 'Skor harus ' + min + '-' + max + ' sesuai mutu ' + input.dataset.label
                        : ''
                );
            }

            function terapkan(radio, dariKlik) {
                const card = radio.closest('[data-aspek-card]');
                let inputAktif = null;

                card.querySelectorAll('[data-mutu-radio]').forEach(function (r) {
                    const wrap = r.closest('label').querySelector('[data-skor-wrap]');
                    const input = wrap.querySelector('.komponen-input');
                    const aktif = r === radio;

                    wrap.classList.toggle('hidden', ! aktif);
                    wrap.classList.toggle('flex', aktif);
                    input.disabled = ! aktif;
                    input.required = aktif;

                    if (aktif) {
                        inputAktif = input;
                    } else if (input.value !== '') {
                        input.value = '';
                        input.setCustomValidity('');
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });

                if (inputAktif) {
                    cek(inputAktif);
                    if (dariKlik) {
                        inputAktif.focus();
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-mutu-radio]').forEach(function (radio) {
                    radio.addEventListener('change', function () { terapkan(radio, true); });
                    if (radio.checked) {
                        terapkan(radio, false);
                    }
                });

                document.querySelectorAll('.komponen-input').forEach(function (input) {
                    input.addEventListener('input', function () { cek(input); });
                });
            });
        })();
    </script>
@endonce
