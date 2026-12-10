<x-layouts.app title="Delegasi" subtitle="Pengganti Kepala Cabang dan approver yang berhalangan (Surat Edaran 031/PT GHA-DIR/VII/2025). Dokumen tampil dengan nama pejabat yang menandatangani, tanpa penanda delegasi.">
    <x-read-only-notice menu="delegasi" />
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @can('menu', ['delegasi', 'edit'])
        <form method="POST" action="{{ route('master.delegations.store') }}" class="card space-y-4 p-5 lg:self-start">
            @csrf
            <h3 class="font-semibold">Atur delegasi</h3>
            <div>
                <label class="form-label">Pejabat yang cuti/berhalangan</label>
                <select name="from_user_id" class="form-input" required>
                    @if ($branchHeads->isNotEmpty())
                        <optgroup label="Kepala Cabang (pengaju)">
                            @foreach ($branchHeads as $head)<option value="{{ $head->id }}" @selected(old('from_user_id') == $head->id)>{{ $head->name }} · {{ $head->branch?->name ?? $head->positionLabel() }}</option>@endforeach
                        </optgroup>
                    @endif
                    <optgroup label="Approver">
                        @foreach ($approvers->where('is_alternate', false) as $approver)<option value="{{ $approver->id }}" @selected(old('from_user_id') == $approver->id)>{{ $approver->name }} · {{ $approver->positionLabel() }}</option>@endforeach
                    </optgroup>
                </select>
            </div>
            <div>
                <label class="form-label">Penerima delegasi</label>
                <select name="to_user_id" class="form-input" required>
                    @if ($standIns->where('role', \App\Enums\Role::Penaksir)->isNotEmpty())
                        <optgroup label="Penaksir (pengganti Kepala Cabang)">
                            @foreach ($standIns->where('role', \App\Enums\Role::Penaksir) as $standIn)<option value="{{ $standIn->id }}" @selected(old('to_user_id') == $standIn->id)>{{ $standIn->name }} · {{ $standIn->branch?->name ?? 'Penaksir' }}</option>@endforeach
                        </optgroup>
                    @endif
                    <optgroup label="Approver">
                        @foreach ($approvers as $approver)<option value="{{ $approver->id }}" @selected(old('to_user_id') == $approver->id)>{{ $approver->name }} · {{ $approver->positionsLabel() }}</option>@endforeach
                    </optgroup>
                </select>
                @error('to_user_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="form-label">Mulai</label><input type="date" name="starts_on" value="{{ now()->toDateString() }}" class="form-input" required></div>
                <div><label class="form-label">Selesai</label><input type="date" name="ends_on" value="{{ now()->addDays(3)->toDateString() }}" class="form-input" required></div>
            </div>
            <div><label class="form-label">Alasan</label><input name="reason" placeholder="mis. cuti tahunan" class="form-input"></div>
            <button class="btn btn-primary w-full">Simpan delegasi</button>
            <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                <p class="font-semibold">Acuan pejabat alternatif</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    <li>Kepala Cabang → Penaksir (cabang sama), Area Manager, atau AOM, yang lalu mengajukan atas nama cabang</li>
                    <li>Area Manager → Area Operation Manager</li>
                    <li>GM Sales &amp; Distribution → GM Operasional (dirangkap Direktur PT GCDA; atur di jabatan tambahan pengguna)</li>
                    <li>Direktur Utama → Direktur Keuangan bersama GM S&amp;D / GM Operasional (GCDA: Direktur Bisnis &amp; Operasional)</li>
                    <li>Direksi PT (mis. Direktur Utama atau Direktur GCDA) → Direktur PT lain atau alternatif di perusahaan yang sama</li>
                    <li>Direktur Bisnis &amp; Operasional → Direktur Utama atau Direktur Keuangan</li>
                </ul>
            </div>
        </form>
        @endcan

        <div class="card overflow-hidden lg:col-span-2">
            <table class="table-base">
                <thead><tr><th>Dari</th><th>Kepada</th><th>Periode</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($delegations as $delegation)
                    @php $active = now()->between($delegation->starts_on->startOfDay(), $delegation->ends_on->endOfDay()); @endphp
                    <tr>
                        <td>{{ $delegation->fromUser->name }}<p class="text-xs text-slate-500">{{ $delegation->fromUser->positionLabel() }}{{ $delegation->fromUser->role === \App\Enums\Role::KepalaCabang && $delegation->fromUser->branch ? ' · '.$delegation->fromUser->branch->name : '' }}</p></td>
                        <td>{{ $delegation->toUser->name }}<p class="text-xs text-slate-500">{{ $delegation->toUser->positionsLabel() }}</p></td>
                        <td class="text-xs whitespace-nowrap">{{ $delegation->starts_on->format('d-m-Y') }} s.d. {{ $delegation->ends_on->format('d-m-Y') }}<p class="text-slate-500">{{ $delegation->reason }}</p></td>
                        <td>@if ($active)<span class="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span>@else<span class="badge bg-slate-100 text-slate-500 ring-slate-300">Tidak aktif</span>@endif</td>
                        @can('menu', ['delegasi', 'edit'])
                        <td class="text-right"><form method="POST" action="{{ route('master.delegations.destroy', $delegation) }}" onsubmit="return confirm('Hapus delegasi ini?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button></form></td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">Belum ada delegasi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $delegations->links() }}</div>
</x-layouts.app>
