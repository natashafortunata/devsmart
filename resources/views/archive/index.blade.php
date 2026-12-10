@php($user = auth()->user())
<x-layouts.app title="Arsip" subtitle="Pengajuan selesai (disetujui atau ditolak). Arsip disimpan paling lama 1 tahun setelah diunduh pengaju atau Teller.">
    <form method="GET" class="card p-5" x-data="{ more: {{ collect($filters)->except('q')->filter()->isNotEmpty() ? 'true' : 'false' }} }">
        <div class="flex flex-col gap-3 md:flex-row">
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nomor memo atau nama nasabah" class="form-input md:flex-1">
            <input name="sbg" value="{{ $filters['sbg'] ?? '' }}" placeholder="Nomor SBG" class="form-input md:w-56">
            <button class="btn btn-primary">Cari</button>
            <button type="button" class="btn btn-secondary" @click="more = !more">Filter lain</button>
        </div>
        <div x-show="more" x-cloak class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <select name="branch_id" class="form-input">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->name }}</option>@endforeach
            </select>
            <select name="type" class="form-input">
                <option value="">Semua jenis deviasi</option>
                @foreach ($types as $type)<option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach
            </select>
            <select name="status" class="form-input">
                <option value="">Disetujui &amp; ditolak</option>
                <option value="disetujui" @selected(($filters['status'] ?? '') === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected(($filters['status'] ?? '') === 'ditolak')>Ditolak</option>
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-input" title="Dari tanggal">
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-input" title="Sampai tanggal">
            <label class="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2">
                <input type="checkbox" name="sbg_missing" value="1" @checked($filters['sbg_missing'] ?? false) class="rounded border-slate-300 text-brand-600"> Hanya yang SBG belum diisi
            </label>
        </div>
    </form>

    {{-- Ponsel: daftar kartu agar tidak perlu menggeser tabel ke samping. --}}
    <div class="card mt-4 divide-y divide-slate-100 overflow-hidden sm:hidden">
        @forelse ($submissions as $submission)
            <div class="px-4 py-3.5">
                <div class="flex items-start justify-between gap-3">
                    @if ($submission->needsSbg() && $submission->sbgEditableBy($user))
                        <x-sbg-trigger :submission="$submission" class="min-w-0 truncate text-sm font-semibold text-brand-700">{{ $submission->number }}</x-sbg-trigger>
                    @else
                        <a href="{{ route('submissions.show', $submission) }}" class="min-w-0 truncate text-sm font-semibold text-brand-700">{{ $submission->number }}</a>
                    @endif
                    <x-status-badge :status="$submission->status" />
                </div>
                <p class="mt-1 font-medium text-slate-800">{{ $submission->customer_name }}</p>
                <p class="text-xs text-slate-500">{{ $submission->perihal() }}</p>
                <p class="text-xs text-slate-500">{{ $submission->branch->name }} ({{ $submission->company->code }}) · selesai {{ tanggal($submission->finished_at, false) }} · {{ $submission->downloads_count }} unduhan</p>
                <div class="mt-2 flex items-center justify-between gap-3">
                    @if ($submission->sbg_number)
                        <span class="font-mono text-xs">SBG {{ $submission->sbg_number }}</span>
                    @elseif ($submission->sbgEditableBy($user))
                        <x-sbg-trigger :submission="$submission" class="badge bg-amber-50 text-amber-700 ring-amber-300 hover:bg-amber-100">Isi SBG</x-sbg-trigger>
                    @elseif ($submission->status === \App\Enums\SubmissionStatus::Disetujui)
                        <span class="badge bg-amber-50 text-amber-700 ring-amber-300">SBG belum diisi</span>
                    @else
                        <span></span>
                    @endif
                    <a href="{{ route('archive.download', $submission) }}" download class="btn btn-secondary btn-sm">Unduh PDF</a>
                </div>
            </div>
        @empty
            <p class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada arsip yang cocok dengan pencarian.</p>
        @endforelse
    </div>

    <div class="card mt-4 hidden overflow-hidden sm:block">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Nomor</th><th>Nasabah</th><th>Cabang</th><th>Status</th><th>SBG</th><th>Selesai</th><th>Unduhan</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($submissions as $submission)
                    <tr class="hover:bg-slate-50">
                        <td class="font-semibold whitespace-nowrap">
                            @if ($submission->needsSbg() && $submission->sbgEditableBy($user))
                                <x-sbg-trigger :submission="$submission" class="text-brand-700 hover:underline">{{ $submission->number }}</x-sbg-trigger>
                            @else
                                <a href="{{ route('submissions.show', $submission) }}" class="text-brand-700 hover:underline">{{ $submission->number }}</a>
                            @endif
                        </td>
                        <td>{{ $submission->customer_name }}<p class="text-xs text-slate-500">{{ $submission->perihal() }}</p></td>
                        <td class="whitespace-nowrap">{{ $submission->branch->name }}<p class="text-xs text-slate-500">{{ $submission->company->code }}</p></td>
                        <td><x-status-badge :status="$submission->status" /></td>
                        <td class="whitespace-nowrap">
                            @if ($submission->sbg_number)
                                <span class="font-mono text-xs">{{ $submission->sbg_number }}</span>
                            @elseif ($submission->sbgEditableBy($user))
                                <x-sbg-trigger :submission="$submission" class="badge bg-amber-50 text-amber-700 ring-amber-300 hover:bg-amber-100">Isi SBG</x-sbg-trigger>
                            @elseif ($submission->status === \App\Enums\SubmissionStatus::Disetujui)
                                <span class="badge bg-amber-50 text-amber-700 ring-amber-300">SBG belum diisi</span>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="text-xs whitespace-nowrap text-slate-500">{{ tanggal($submission->finished_at, false) }}</td>
                        <td class="text-center text-xs">{{ $submission->downloads_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('archive.download', $submission) }}" download class="btn btn-secondary btn-sm">Unduh PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-14 text-center text-sm text-slate-500">Tidak ada arsip yang cocok dengan pencarian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $submissions->links() }}</div>
    <x-sbg-modal />
</x-layouts.app>
