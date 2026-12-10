@php use App\Enums\SubmissionStatus; @endphp
<x-layouts.app title="Pengajuan" subtitle="Daftar pengajuan deviasi sesuai hak akses Anda">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('submissions.index') }}" class="rounded-full px-3.5 py-1.5 text-sm font-medium {{ ! $status ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">Semua <span class="opacity-70">{{ $counts->sum() }}</span></a>
            @foreach (SubmissionStatus::cases() as $case)
                <a href="{{ route('submissions.index', ['status' => $case->value]) }}" class="rounded-full px-3.5 py-1.5 text-sm font-medium {{ $status === $case->value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $case->label() }} <span class="opacity-70">{{ $counts[$case->value] ?? 0 }}</span></a>
            @endforeach
        </div>
        @if (auth()->user()->canCreateSubmissions())
            <a href="{{ route('submissions.create') }}" class="btn btn-primary">+ Buat pengajuan</a>
        @endif
    </div>

    <form class="mt-4" method="GET">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="relative max-w-md">
            <svg class="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input name="q" value="{{ request('q') }}" placeholder="Cari nomor memo, nama nasabah, atau nomor SBG" class="form-input pl-10">
        </div>
    </form>

    {{-- Ponsel: daftar kartu agar tidak perlu menggeser tabel ke samping. --}}
    <div class="card mt-4 divide-y divide-slate-100 overflow-hidden sm:hidden">
        @forelse ($submissions as $submission)
            <a href="{{ route('submissions.show', $submission) }}" class="block px-4 py-3.5 active:bg-slate-50">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 truncate text-sm font-semibold text-slate-800">{{ $submission->number ?? 'Draf #'.$submission->id }}</p>
                    <x-status-badge :status="$submission->status" />
                </div>
                <p class="mt-1 font-medium text-slate-800">{{ $submission->customer_name }}</p>
                <p class="text-xs text-slate-500">{{ rupiah($submission->disbursement) }} · {{ $submission->branch->name }} ({{ $submission->company->code }})</p>
                <div class="mt-2 flex flex-wrap items-center gap-1">
                    @forelse ($submission->deviationTypeEnums() as $type)
                        <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $type->label() }}</span>
                    @empty
                        <span class="text-xs text-slate-400">Belum dievaluasi</span>
                    @endforelse
                    <span class="ml-auto text-xs text-slate-400">{{ $submission->updated_at->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <div class="px-4 py-12 text-center">
                <p class="text-sm font-medium text-slate-600">Belum ada pengajuan di sini.</p>
                <p class="mt-1 text-xs text-slate-400">Ubah filter atau buat pengajuan baru.</p>
            </div>
        @endforelse
    </div>

    <div class="card mt-4 hidden overflow-hidden sm:block">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                <tr><th>Nomor</th><th>Nasabah</th><th>Deviasi</th><th>Cabang</th><th>Status</th><th>Diperbarui</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($submissions as $submission)
                    <tr class="hover:bg-slate-50">
                        <td class="font-semibold whitespace-nowrap text-slate-800">{{ $submission->number ?? 'Draf #'.$submission->id }}</td>
                        <td><p class="font-medium">{{ $submission->customer_name }}</p><p class="text-xs text-slate-500">{{ rupiah($submission->disbursement) }}</p></td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse ($submission->deviationTypeEnums() as $type)
                                    <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $type->label() }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">Belum dievaluasi</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ $submission->branch->name }}<p class="text-xs text-slate-500">{{ $submission->company->code }}</p></td>
                        <td><x-status-badge :status="$submission->status" /></td>
                        <td class="text-xs whitespace-nowrap text-slate-500">{{ $submission->updated_at->diffForHumans() }}</td>
                        <td class="text-right"><a href="{{ route('submissions.show', $submission) }}" class="btn btn-secondary btn-sm">Buka</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-14 text-center">
                        <p class="text-sm font-medium text-slate-600">Belum ada pengajuan di sini.</p>
                        <p class="mt-1 text-xs text-slate-400">Ubah filter atau buat pengajuan baru.</p>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $submissions->links() }}</div>
</x-layouts.app>
