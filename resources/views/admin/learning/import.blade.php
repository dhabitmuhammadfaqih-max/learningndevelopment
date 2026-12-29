<x-dashboard-layout title="Import Jadwal Training">
    <div class="learning-ui">
    <div class="max-w-5xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-800">Import Jadwal Training</h2>
                <p class="text-sm text-slate-500">Ambil kolom Materi Training, Peserta Training, dan OJT / Materi di Ruangan dari file Excel.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.learning.import.template') }}" class="rounded-xl border px-4 py-2 text-sm font-semibold">Unduh Template</a>
                <a href="{{ route('admin.learning.index') }}" class="rounded-xl border px-4 py-2 text-sm font-semibold">Kembali</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($rows === [])
            <form method="POST" action="{{ route('admin.learning.import.preview') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 shadow-sm space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="text-sm text-slate-500">Tahun pelatihan
                        <input name="year" type="number" min="2000" max="2100" required value="{{ old('year', $activeYear) }}" class="mt-1 w-full rounded-xl border-slate-200">
                    </label>
                    <label class="text-sm text-slate-500">File Excel (.xlsx / .xls, maks 2 MB)
                        <input name="import_file" type="file" required accept=".xlsx,.xls" class="mt-1 w-full rounded-xl border border-slate-200 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold hover:file:bg-slate-200">
                    </label>
                </div>
                <button class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Pratinjau</button>
            </form>
        @else
            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-sm text-slate-500">Tahun pelatihan: <span class="font-semibold text-slate-700">{{ $activeYear }}</span></p>
                        <p class="text-sm text-slate-500">{{ count($rows) }} baris terbaca. Periksa dulu sebelum menyimpan.</p>
                    </div>
                    <a href="{{ route('admin.learning.import') }}" class="text-sm text-blue-600">Ulangi unggah</a>
                </div>

                @if ($truncated)
                    <p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">File lebih dari 500 baris. Hanya 500 baris pertama yang dibaca.</p>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-xs uppercase text-slate-400">
                                <th class="py-2 pr-3">Baris</th>
                                <th class="py-2 pr-3">Materi Training</th>
                                <th class="py-2 pr-3">Peserta Training</th>
                                <th class="py-2 pr-3">OJT / Materi di Ruangan</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-3 text-slate-400">{{ $row['row'] }}</td>
                                    <td class="py-2 pr-3 font-semibold text-slate-700">{{ $row['title'] }}</td>
                                    <td class="py-2 pr-3 whitespace-pre-line text-slate-600">{{ $row['participants'] ?: '-' }}</td>
                                    <td class="py-2 pr-3 text-slate-600">{{ $row['method'] ?: '-' }}</td>
                                    <td class="py-2">
                                        @if ($row['status'] === 'Duplikat')
                                            <span class="rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">Duplikat</span>
                                        @else
                                            <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700">Baru</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('admin.learning.import.store') }}" class="mt-6 flex flex-wrap items-center gap-4">
                    @csrf
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="radio" name="duplicate_action" value="skip" checked class="border-slate-300">
                        Lewati duplikat
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="radio" name="duplicate_action" value="update" class="border-slate-300">
                        Perbarui duplikat
                    </label>
                    <button class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan Import</button>
                </form>

                <form method="POST" action="{{ route('admin.learning.import.cancel') }}" class="mt-2">
                    @csrf
                    <button class="text-sm text-slate-500">Batalkan pratinjau</button>
                </form>
            </div>
        @endif
    </div>
</div>
</x-dashboard-layout>
