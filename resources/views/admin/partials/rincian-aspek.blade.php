{{-- Rincian skor + catatan / file bukti per aspek, untuk halaman detail HRD.
     Variabel: $penilaian (Evaluation | OfficialEvaluation), $modelClass (kelas modelnya),
               $fileRoute (nama route file bukti). --}}
@php
    $notes = $penilaian->notes->keyBy('aspek');
@endphp
<details open style="margin-top:14px;">
    <summary style="cursor:pointer; font-size:13px; font-weight:600; color:#334155;">Rincian per aspek &amp; catatan / bukti</summary>

    <table style="width:100%; border-collapse:collapse; margin-top:10px; font-size:12.5px;">
        <thead>
            <tr style="text-align:left; color:#94a3b8; font-size:11.5px;">
                <th style="padding:4px 8px 4px 0; font-weight:600;">Aspek</th>
                <th style="padding:4px 8px; font-weight:600;">Bobot</th>
                <th style="padding:4px 0; font-weight:600;">Skor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($modelClass::WEIGHTS as $key => $bobot)
                @php $note = $notes[$key] ?? null; @endphp
                <tr style="border-top:1px solid #f1f5f9; vertical-align:top;">
                    <td style="padding:8px 8px 8px 0;">
                        <div style="font-weight:600; color:#334155;">{{ $modelClass::LABELS[$key] }}</div>

                        @if ($note && (filled($note->catatan) || $note->file_path))
                            <div style="margin-top:6px; background:#f8fafc; border:1px solid #f1f5f9; border-radius:8px; padding:8px 10px;">
                                <div style="font-size:10.5px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8;">Catatan / Bukti</div>
                                @if (filled($note->catatan))
                                    <div style="white-space:pre-line; color:#475569; line-height:1.5; margin-top:2px;">{{ $note->catatan }}</div>
                                @endif
                                @if ($note->file_path)
                                    <a href="{{ route($fileRoute, $note->id) }}" target="_blank" rel="noopener"
                                       style="display:inline-block; margin-top:4px; color:#2563eb; font-weight:600; word-break:break-all;">
                                        &#128206; {{ $note->file_name }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td style="padding:8px; white-space:nowrap; color:#64748b;">{{ rtrim(rtrim(number_format($bobot, 1), '0'), '.') }}%</td>
                    <td style="padding:8px 0; white-space:nowrap; font-weight:600; color:#334155;">{{ \App\Models\Evaluation::skorDenganMutu($penilaian->$key) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</details>
