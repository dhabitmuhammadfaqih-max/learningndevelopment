<x-dashboard-layout title="Form Training"><div class="learning-ui"><div x-data="{ visibility: @js(old('visibility_type', $training->visibility_type ?? 'all')), selectedDepartments: @js(collect(old('visibility_departments', isset($training) ? ($training->visibility_departments ?? ($training->visibility_department ? [$training->visibility_department] : [])) : []))->values()), selected: @js(collect(old('target_user_ids', isset($training) ? $training->targetUsers->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->values()), names: @js($employees->pluck('name', 'id')), departmentSearch: '', employeeSearch: '', trainerSearch: '', trainer: @js(old('trainer', $training->trainer ?? '')) }" class="max-w-2xl mx-auto rounded-2xl bg-white p-6 shadow-sm"><h2 class="text-xl font-bold">{{ isset($training) ? 'Edit' : 'Buat' }} Training</h2>@if($learningRequest)<div class="mt-3 rounded-xl bg-blue-50 p-3 text-sm text-blue-700">Data usulan dari {{ $learningRequest->proposer->name ?? '-' }}. HRD masih bisa mengedit.</div>@endif<form method="POST" action="{{ isset($training) ? route('admin.learning.update', $training) : route('admin.learning.store') }}" class="mt-5 space-y-4">@csrf @if(isset($training)) @method('PUT') @endif @if($learningRequest)<input type="hidden" name="learning_request_id" value="{{ $learningRequest->id }}">@endif<select name="type" required class="w-full rounded-xl border-slate-200"><option value="internal" @selected(old('type', $training->type ?? 'external') === 'internal')>Internal</option><option value="external" @selected(old('type', $training->type ?? 'external') === 'external')>External</option></select><input name="title" required value="{{ old('title', $training->title ?? $learningRequest?->training_title ?? '') }}" placeholder="Judul training" class="w-full rounded-xl border-slate-200"><textarea name="description" placeholder="Deskripsi" class="w-full rounded-xl border-slate-200">{{ old('description', $training->description ?? '') }}</textarea><textarea name="participants_text" rows="3" maxlength="10000" placeholder="Peserta training (opsional). Tulis nama peserta, satu per baris." class="w-full rounded-xl border-slate-200">{{ old('participants_text', $training->participants_text ?? '') }}</textarea><textarea name="training_material" rows="3" maxlength="10000" placeholder="OJT / materi training (opsional)" class="w-full rounded-xl border-slate-200">{{ old('training_material', $training->training_material ?? '') }}</textarea><div class="grid gap-4 sm:grid-cols-2"><label class="text-sm text-slate-500">Tahun rencana (opsional)<input name="planned_year" type="number" min="2026" max="2100" value="{{ old('planned_year', $training->planned_year ?? optional($training->start_date ?? $learningRequest?->proposed_start_date)->format('Y')) }}" class="mt-1 w-full rounded-xl border-slate-200"></label><label class="text-sm text-slate-500">Bulan rencana (opsional)<select name="planned_month" class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih bulan</option>@foreach(range(1, 12) as $month)<option value="{{ $month }}" @selected(old('planned_month', $training->planned_month ?? optional($training->start_date ?? $learningRequest?->proposed_start_date)->format('n')) == $month)>{{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}</option>@endforeach</select></label><label class="text-sm text-slate-500">Tanggal pasti (opsional, diisi H-30)<input name="start_date" type="date" value="{{ old('start_date', isset($training) && ! $training->planned_month ? optional($training->start_date)->format('Y-m-d') : '') }}" class="mt-1 w-full rounded-xl border-slate-200"></label><label class="text-sm text-slate-500">Jam mulai (opsional)<input name="start_time" type="time" value="{{ old('start_time', optional($training->start_time ?? null)->format('H:i')) }}" class="mt-1 w-full rounded-xl border-slate-200"></label><label class="text-sm text-slate-500">Tanggal selesai (opsional)<input name="end_date" type="date" value="{{ old('end_date', isset($training) && ! $training->planned_month ? optional($training->end_date)->format('Y-m-d') : '') }}" class="mt-1 w-full rounded-xl border-slate-200"></label><label class="text-sm text-slate-500">Jam selesai (opsional)<input name="end_time" type="time" value="{{ old('end_time', optional($training->end_time ?? null)->format('H:i')) }}" class="mt-1 w-full rounded-xl border-slate-200"></label></div><input name="location" value="{{ old('location', $training->location ?? '') }}" placeholder="Lokasi" class="w-full rounded-xl border-slate-200"><div>
<label class="block text-sm font-semibold text-slate-700">Trainer / instruktur</label>
<input type="search" x-model="trainerSearch" placeholder="Cari nama trainer..." aria-label="Cari trainer" class="mt-2 w-full rounded-xl border-slate-200 text-sm">
<input type="hidden" name="trainer" value="{{ old('trainer', $training->trainer ?? '') }}" x-model="trainer">
<div class="mt-2 max-h-56 space-y-2 overflow-y-auto rounded-xl border border-slate-200 p-2">
@foreach ($employees as $employee)
<button type="button"
        x-show="@js(strtolower($employee->name.' '.($employee->nik ?: '').' '.($employee->departemen ?: ''))).includes(trainerSearch.toLowerCase())"
        @click="trainer === @js($employee->name) ? trainer = '' : trainer = @js($employee->name)"
        :class="trainer === @js($employee->name) ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600'"
        class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-sm">
    <span>{{ $employee->name }} — {{ $employee->nik ?: 'NIK kosong' }}</span>
    <span x-show="trainer === @js($employee->name)" class="text-xs font-bold">Dipilih</span>
</button>
@endforeach
</div>
<p class="mt-2 text-xs font-semibold text-slate-500" x-show="trainer" x-text="'Trainer: ' + trainer"></p>
</div><input name="quota" type="number" min="1" value="{{ old('quota', $training->quota ?? '') }}" placeholder="Kuota" class="w-full rounded-xl border-slate-200"><div class="rounded-xl border border-slate-200 p-4">
<label class="block text-sm font-semibold text-slate-700">Munculkan untuk
<select name="visibility_type" x-model="visibility" class="mt-2 w-full rounded-xl border-slate-200">
<option value="all">Semua pegawai</option>
<option value="department">Departemen tertentu</option>
<option value="person">Pegawai tertentu</option>
</select>
</label>
<div x-show="visibility === 'department'" class="mt-3">
<p class="text-sm text-slate-500">Departemen yang dapat melihat <span class="text-xs text-slate-400">(klik untuk pilih, klik lagi untuk batal)</span></p>
<input x-model="departmentSearch" type="search" placeholder="Cari departemen..." aria-label="Cari departemen" class="mt-2 w-full rounded-xl border-slate-200 text-sm">
<div class="mt-2 max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 p-2">
@foreach ($departments as $department)
<button type="button"
        @click="selectedDepartments.includes(@js($department)) ? selectedDepartments = selectedDepartments.filter(item => item !== @js($department)) : selectedDepartments.push(@js($department))"
        x-show="@js(strtolower($department)).includes(departmentSearch.toLowerCase())"
        :class="selectedDepartments.includes(@js($department)) ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600'"
        class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-sm">
    <span>{{ $department }}</span>
    <span x-show="selectedDepartments.includes(@js($department))" class="text-xs font-bold">Dipilih</span>
</button>
@endforeach
</div>
<template x-for="department in selectedDepartments" :key="department">
    <input type="hidden" name="visibility_departments[]" :value="department">
</template>
<p class="mt-2 text-xs font-semibold text-slate-500" x-show="selectedDepartments.length" x-text="'Untuk departemen: ' + selectedDepartments.join(', ')"></p>
</div>
<div x-show="visibility === 'person'" class="mt-3">
<p class="text-sm text-slate-500">Pegawai yang dapat melihat <span class="text-xs text-slate-400">(klik untuk pilih, klik lagi untuk batal)</span></p>
<input x-model="employeeSearch" type="search" placeholder="Cari nama, NIK, atau departemen..." aria-label="Cari pegawai" class="mt-2 w-full rounded-xl border-slate-200 text-sm">
<div class="mt-2 max-h-64 space-y-2 overflow-y-auto rounded-xl border border-slate-200 p-2">
@foreach ($employees as $employee)
<button type="button"
        x-show="@js(strtolower($employee->name.' '.($employee->nik ?: '').' '.($employee->departemen ?: ''))).includes(employeeSearch.toLowerCase())"
        @click="selected.includes({{ $employee->id }}) ? selected = selected.filter(id => id !== {{ $employee->id }}) : selected.push({{ $employee->id }})"
        :class="selected.includes({{ $employee->id }}) ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600'"
        class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-sm">
    <span>{{ $employee->name }} — {{ $employee->nik ?: 'NIK kosong' }}{{ $employee->departemen ? ' — '.$employee->departemen : '' }}</span>
    <span x-show="selected.includes({{ $employee->id }})" class="text-xs font-bold">Dipilih</span>
</button>
@endforeach
</div>
<template x-for="id in selected" :key="id">
    <input type="hidden" name="target_user_ids[]" :value="id">
</template>
<div class="mt-2 flex flex-wrap items-center gap-2" x-show="selected.length">
    <span class="text-xs font-semibold text-slate-500">Untuk pegawai:</span>
    <template x-for="id in selected" :key="'chip-' + id">
        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700" x-text="names[id] || id"></span>
    </template>
</div>
</div>
</div>
<button class="rounded-xl bg-blue-600 px-5 py-2.5 font-semibold text-white">Simpan</button></form></div></div>
</x-dashboard-layout>
