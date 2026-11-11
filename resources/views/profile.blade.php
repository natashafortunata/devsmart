<x-layouts.app title="Profil">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">{{ $user->initials() }}</span>
                <div>
                    <p class="text-lg font-semibold">{{ $user->name }}</p>
                    <p class="text-sm text-slate-500">{{ $user->positionLabel() }}</p>
                </div>
            </div>
            <dl class="mt-6 space-y-3 text-sm">
                @foreach (['Username' => $user->username, 'Email' => $user->email, 'Peran' => $user->role->label(), 'Perusahaan' => $user->company?->name ?? 'Holding / Pusat', 'Area' => $user->area?->name ?? '-', 'Cabang' => $user->branch?->name ?? '-'] as $label => $value)
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-4 text-xs text-slate-500">Tanda tangan tidak disimpan di profil; Anda menggambar atau mengunggahnya setiap kali menandatangani.</p>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">Ubah kata sandi</h2>
            <div><label class="form-label">Kata sandi saat ini</label><input type="password" name="current_password" class="form-input" required></div>
            <div><label class="form-label">Kata sandi baru</label><input type="password" name="password" class="form-input" required><p class="form-hint">Minimal 8 karakter.</p></div>
            <div><label class="form-label">Ulangi kata sandi baru</label><input type="password" name="password_confirmation" class="form-input" required></div>
            <button class="btn btn-primary">Simpan kata sandi</button>
        </form>
    </div>
</x-layouts.app>
