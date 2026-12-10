import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Pagination, StatusBadge } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx } from '../../lib/format';

const pill = (active) => cx('rounded-full px-3.5 py-1.5 text-sm font-medium', active ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50');

function Deviations({ items }) {
    if (items.length === 0) {
        return <span className="text-xs text-slate-400">Belum dievaluasi</span>;
    }
    return items.map((label) => (
        <span key={label} className="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">
            {label}
        </span>
    ));
}

function Empty() {
    return (
        <>
            <p className="text-sm font-medium text-slate-600">Belum ada pengajuan di sini.</p>
            <p className="mt-1 text-xs text-slate-400">Ubah filter atau buat pengajuan baru.</p>
        </>
    );
}

export default function SubmissionsIndex({ submissions, status, search, total, filters, canCreate }) {
    const [query, setQuery] = useState(search);

    const submitSearch = (event) => {
        event.preventDefault();
        router.get('/pengajuan', { status: status || undefined, q: query || undefined }, { preserveState: true });
    };

    return (
        <AppLayout title="Pengajuan" subtitle="Daftar pengajuan deviasi sesuai hak akses Anda">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-wrap gap-2">
                    <Link href="/pengajuan" className={pill(!status)}>
                        Semua <span className="opacity-70">{total}</span>
                    </Link>
                    {filters.map((filter) => (
                        <Link key={filter.value} href={`/pengajuan?status=${filter.value}`} className={pill(status === filter.value)}>
                            {filter.label} <span className="opacity-70">{filter.count}</span>
                        </Link>
                    ))}
                </div>
                {canCreate && (
                    <Link href="/pengajuan/create" className="btn btn-primary">
                        + Buat pengajuan
                    </Link>
                )}
            </div>

            <form className="mt-4" onSubmit={submitSearch}>
                <div className="relative max-w-md">
                    <svg className="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7" />
                        <path d="M20 20l-3.5-3.5" />
                    </svg>
                    <input name="q" value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Cari nomor memo, nama nasabah, atau nomor SBG" className="form-input pl-10" />
                </div>
            </form>

            {/* Ponsel: daftar kartu agar tidak perlu menggeser tabel ke samping. */}
            <div className="card mt-4 divide-y divide-slate-100 overflow-hidden sm:hidden">
                {submissions.data.length === 0 && (
                    <div className="px-4 py-12 text-center">
                        <Empty />
                    </div>
                )}
                {submissions.data.map((submission) => (
                    <Link key={submission.id} href={submission.href} className="block px-4 py-3.5 active:bg-slate-50">
                        <div className="flex items-start justify-between gap-3">
                            <p className="min-w-0 truncate text-sm font-semibold text-slate-800">{submission.number}</p>
                            <StatusBadge status={submission.status} />
                        </div>
                        <p className="mt-1 font-medium text-slate-800">{submission.customer}</p>
                        <p className="text-xs text-slate-500">
                            {submission.disbursement} · {submission.branch} ({submission.company})
                        </p>
                        <div className="mt-2 flex flex-wrap items-center gap-1">
                            <Deviations items={submission.deviations} />
                            <span className="ml-auto text-xs text-slate-400">{submission.updated}</span>
                        </div>
                    </Link>
                ))}
            </div>

            <div className="card mt-4 hidden overflow-hidden sm:block">
                <div className="overflow-x-auto">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>Nasabah</th>
                                <th>Deviasi</th>
                                <th>Cabang</th>
                                <th>Status</th>
                                <th>Diperbarui</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {submissions.data.length === 0 && (
                                <tr>
                                    <td colSpan={7} className="py-14 text-center">
                                        <Empty />
                                    </td>
                                </tr>
                            )}
                            {submissions.data.map((submission) => (
                                <tr key={submission.id} className="hover:bg-slate-50">
                                    <td className="font-semibold whitespace-nowrap text-slate-800">{submission.number}</td>
                                    <td>
                                        <p className="font-medium">{submission.customer}</p>
                                        <p className="text-xs text-slate-500">{submission.disbursement}</p>
                                    </td>
                                    <td>
                                        <div className="flex flex-wrap gap-1">
                                            <Deviations items={submission.deviations} />
                                        </div>
                                    </td>
                                    <td className="whitespace-nowrap">
                                        {submission.branch}
                                        <p className="text-xs text-slate-500">{submission.company}</p>
                                    </td>
                                    <td>
                                        <StatusBadge status={submission.status} />
                                    </td>
                                    <td className="text-xs whitespace-nowrap text-slate-500">{submission.updated}</td>
                                    <td className="text-right">
                                        <Link href={submission.href} className="btn btn-secondary btn-sm">
                                            Buka
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={submissions} />
            </div>
        </AppLayout>
    );
}
