<x-layouts.app title="Profile">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <h2 class="text-2xl font-bold text-slate-800">
            Profile & Ganti Password
        </h2>
    </div>

    <div class="w-full flex flex-col gap-5 max-w-3xl">

        {{-- Informasi Akun --}}
        <div class="card bg-base-100 shadow-sm rounded-2xl border border-slate-200">
            <div class="card-body p-0">
                <div class="px-6 py-4 border-b border-slate-200">
                    <h3 class="font-bold text-slate-800">Informasi Akun</h3>
                </div>
                <div class="px-6 py-5 flex flex-col gap-3 text-sm">
                    <div class="flex gap-2">
                        <span class="w-36 text-slate-500 font-medium">Nama</span>
                        <span class="text-slate-800 font-semibold">{{ auth()->user()->nama }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 text-slate-500 font-medium">Email</span>
                        <span class="text-slate-800">{{ auth()->user()->email }}</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="w-36 text-slate-500 font-medium">Role</span>
                        <span class="text-slate-800 capitalize">{{ auth()->user()->role }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Ganti Password --}}
        <div class="card bg-base-100 shadow-sm rounded-2xl border border-slate-200">
            <div class="card-body p-8">
                <h3 class="font-bold text-slate-800 mb-1">Ganti Password</h3>
                <p class="text-sm text-slate-500 mb-6">Isi ketiga kolom di bawah untuk mengganti password akun Anda.</p>

                <form action="{{ route('profile.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Password Lama --}}
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Password Lama <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password_lama"
                            placeholder="Masukkan password lama..."
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('password_lama') border-red-500 @enderror"
                            required>
                        @error('password_lama')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Baru --}}
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Password Baru <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password_baru"
                            placeholder="Minimal 6 karakter..."
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('password_baru') border-red-500 @enderror"
                            required>
                        @error('password_baru')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Konfirmasi Password Baru --}}
                    <div class="mb-8">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">
                            Konfirmasi Password Baru <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password_baru_confirmation"
                            placeholder="Ulangi password baru..."
                            class="w-full px-4 py-2 rounded-lg border-2 border-slate-300
                                   focus:border-primary focus:outline-none
                                   @error('password_baru_confirmation') border-red-500 @enderror"
                            required>
                        @error('password_baru_confirmation')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-primary hover:bg-primary/90
                               text-white font-semibold text-sm transition">
                        <i class="fas fa-key mr-1"></i> Simpan Password
                    </button>

                </form>
            </div>
        </div>

    </div>

</x-layouts.app>
