<x-dashboard-layout title="Materi dan Evaluasi Training">
    <div class="learning-ui">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.learning.index') }}" class="text-sm text-blue-600">← Kelola Training</a>
                <a href="{{ route('admin.learning.training.post-test', $training) }}" class="mt-3 inline-flex rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Kelola Post Test</a>
                <h2 class="mt-2 text-2xl font-extrabold text-slate-800">Materi: {{ $training->title }}</h2>
            </div>
            <div class="flex gap-2 text-xs font-semibold"><span class="rounded-full bg-blue-50 px-3 py-2 text-blue-700">Materi {{ $training->materials->count() }}</span><span class="rounded-full bg-amber-50 px-3 py-2 text-amber-700">Evaluasi {{ $training->feedbacks->count() }}</span></div>
        </div>

        @if(session('success'))<div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Periksa judul, tipe materi, URL, atau file.</div>@endif

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-extrabold text-slate-800">Tambah materi</h3>
            <form method="POST" action="{{ route('admin.learning.training.materials.store', $training) }}" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <input name="title" required placeholder="Judul materi" class="rounded-xl border-slate-200">
                <select name="type" x-data="{ type: 'file' }" x-model="type" class="rounded-xl border-slate-200"><option value="file">Upload file</option><option value="link">Link eksternal</option></select>
                <input name="file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.mp4,.mp3" class="w-full rounded-xl border border-slate-200 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 sm:col-span-2">
                <input name="url" type="url" placeholder="https://... (untuk link eksternal)" class="rounded-xl border-slate-200 sm:col-span-2">
                <button class="rounded-xl bg-blue-600 px-5 py-2.5 font-semibold text-white sm:col-span-2">Tambah materi</button>
            </form>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-extrabold text-slate-800">Daftar materi</h3>
            <div class="mt-4 space-y-2">
                @forelse($training->materials as $material)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 px-4 py-3"><div><p class="font-semibold text-slate-700">{{ $material->title }}</p><p class="text-xs text-slate-400">{{ $material->isLink() ? $material->url : $material->file_name }}</p></div><form method="POST" action="{{ route('admin.learning.training.materials.destroy', [$training, $material]) }}">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-600">Hapus</button></form></div>
                @empty<p class="text-sm text-slate-400">Belum ada materi.</p>@endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-extrabold text-slate-800">Ringkasan evaluasi</h3>
            <p class="mt-2 text-sm text-slate-500">Rata-rata materi: <strong>{{ $avgMaterial ?: '-' }}/5</strong> · Rata-rata instruktur: <strong>{{ $avgTrainer ?: '-' }}/5</strong></p>
            <div class="mt-4 space-y-3">@forelse($training->feedbacks as $feedback)<div class="rounded-xl bg-slate-50 p-4 text-sm"><p class="font-semibold text-slate-700">{{ $feedback->user->name ?? '-' }} · Materi {{ $feedback->rating_material }}/5 · Instruktur {{ $feedback->rating_trainer }}/5</p><p class="mt-1 text-slate-500">{{ $feedback->comment ?: 'Tanpa komentar.' }}</p></div>@empty<p class="text-sm text-slate-400">Belum ada evaluasi.</p>@endforelse</div>
        </section>
    </div>
</div>
</x-dashboard-layout>
