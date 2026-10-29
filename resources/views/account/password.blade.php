<x-dashboard-layout title="Ganti Password">

    <div class="max-w-xl mx-auto">

        @if (session('must_change_password'))
            <div class="mb-6 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
                Password akunmu masih password awal (NIK). Demi keamanan, silakan ganti password dulu sebelum melanjutkan.
            </div>
        @endif

        @if (session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm px-4 py-3">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-100 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-slate-800 mb-1">Ganti Password</h2>
            <p class="text-sm text-slate-500 mb-6 leading-relaxed">
                Password awal akun adalah NIK. Gunakan minimal 8 karakter dan jangan memakai NIK sebagai password.
            </p>

            <form method="POST" action="{{ route('account.password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                @foreach ([
                    ['current_password', 'Password Saat Ini', 'current-password'],
                    ['password', 'Password Baru', 'new-password'],
                    ['password_confirmation', 'Konfirmasi Password Baru', 'new-password'],
                ] as [$name, $label, $autocomplete])
                    <div x-data="{ show: false }">
                        <label for="{{ $name }}" class="block text-sm font-medium text-slate-600 mb-1.5">{{ $label }}</label>
                        <div class="relative">
                            <input id="{{ $name }}" name="{{ $name }}" :type="show ? 'text' : 'password'"
                                   autocomplete="{{ $autocomplete }}" required
                                   class="w-full rounded-xl border-slate-200 text-sm pr-16 focus:border-blue-500 focus:ring-blue-500">
                            <button type="button" @click="show = !show"
                                    class="absolute inset-y-0 right-3 text-xs font-medium text-slate-400 hover:text-slate-600"
                                    x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
                        </div>
                        @error($name)
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <button type="submit"
                        class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-3 transition">
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>

</x-dashboard-layout>
