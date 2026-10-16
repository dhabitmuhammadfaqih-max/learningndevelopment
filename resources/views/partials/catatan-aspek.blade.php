{{-- Catatan penilai + link file bukti untuk satu aspek (hanya tampil kalau ada isinya).
     Variabel: $note (EvaluationNote | OfficialEvaluationNote | null), $fileRoute (nama route file bukti). --}}
@if ($note && (filled($note->catatan) || $note->file_path))
    <div class="mt-2 rounded-lg bg-slate-50 border border-slate-100 px-3 py-2 space-y-1">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Catatan / Bukti</p>
        @if (filled($note->catatan))
            <p class="text-xs text-slate-600 whitespace-pre-line leading-relaxed">{{ $note->catatan }}</p>
        @endif
        @if ($note->file_path)
            <a href="{{ route($fileRoute, $note->id) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline break-all">
                &#128206; {{ $note->file_name }}
            </a>
        @endif
    </div>
@endif
