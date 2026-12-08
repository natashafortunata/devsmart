{{-- Formulir tambah/ubah pengguna; dimuat ke modal saat tombol ditekan (lihat lazyModal di app.js). --}}
<form method="POST" action="{{ $user ? route('master.users.update', $user) : route('master.users.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($user) @method('PUT') @endif
    @include('master.partials.user-fields')
    @if ($user)
        <label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($user->is_active) class="rounded border-slate-300"> Akun aktif</label>
    @endif
    <div class="mt-5 flex justify-end gap-2">
        <button type="button" class="btn btn-secondary" @click="close()">Batal</button>
        <button class="btn btn-primary">Simpan</button>
    </div>
</form>
