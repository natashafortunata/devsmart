import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import SbgModal, { SbgTrigger } from '../../Components/SbgModal';
import { Pagination, StatusBadge } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';

function NumberLink({ submission, className }) {
    if (submission.needsSbg && submission.canFillSbg) {
        return (
            <SbgTrigger sbg={submission.sbg} className={className}>
                {submission.number}
            </SbgTrigger>
        );
    }
    return (
        <Link href={submission.href} className={className}>
            {submission.number}
        </Link>
    );
}

function SbgCell({ submission, empty }) {
    if (submission.sbgNumber) {
        return <span className="font-mono text-xs">{empty === null ? `SBG ${submission.sbgNumber}` : submission.sbgNumber}</span>;
    }
    if (submission.canFillSbg) {
        return (
            <SbgTrigger sbg={submission.sbg} className="badge bg-amber-50 text-amber-700 ring-amber-300 hover:bg-amber-100">
                Isi SBG
            </SbgTrigger>
        );
    }
    if (submission.isApproved) {
        return <span className="badge bg-amber-50 text-amber-700 ring-amber-300">SBG belum diisi</span>;
    }
    return empty ?? <span />;
}

export default function ArchiveIndex({ submissions, filters, branches, types }) {
    const [form, setForm] = useState(filters);
    const [more, setMore] = useState(Object.entries(filters).some(([key, value]) => key !== 'q' && value));
    const set = (key, value) => setForm((current) => ({ ...current, [key]: value }));

    const search = (event) => {
        event.preventDefault();
        const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value !== false).map(([key, value]) => [key, value === true ? 1 : value]));
        router.get('/arsip', query, { preserveState: true });
    };

    return (
        <AppLayout title="Arsip" subtitle="Pengajuan selesai (disetujui atau ditolak). Arsip disimpan paling lama 1 tahun setelah diunduh pengaju atau Teller.">
            <form onSubmit={search} className="card p-5">
                <div className="flex flex-col gap-3 md:flex-row">
                    <input value={form.q} onChange={(event) => set('q', event.target.value)} placeholder="Nomor memo atau nama nasabah" aria-label="Nomor memo atau nama nasabah" className="form-input md:flex-1" />
                    <input value={form.sbg} onChange={(event) => set('sbg', event.target.value)} placeholder="Nomor SBG" aria-label="Nomor SBG" className="form-input md:w-56" />
                    <button type="submit" className="btn btn-primary">
                        Cari
                    </button>
                    <button type="button" className="btn btn-secondary" onClick={() => setMore(!more)}>
                        Filter lain
                    </button>
                </div>
                {more && (
                    <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <select value={form.branch_id} onChange={(event) => set('branch_id', event.target.value)} className="form-input" aria-label="Cabang">
                            <option value="">Semua cabang</option>
                            {branches.map((branch) => (
                                <option key={branch.id} value={branch.id}>
                                    {branch.name}
                                </option>
                            ))}
                        </select>
                        <select value={form.type} onChange={(event) => set('type', event.target.value)} className="form-input" aria-label="Jenis deviasi">
                            <option value="">Semua jenis deviasi</option>
                            {types.map((type) => (
                                <option key={type.value} value={type.value}>
                                    {type.label}
                                </option>
                            ))}
                        </select>
                        <select value={form.status} onChange={(event) => set('status', event.target.value)} className="form-input" aria-label="Status">
                            <option value="">Disetujui &amp; ditolak</option>
                            <option value="disetujui">Disetujui</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                        <input type="date" value={form.from} onChange={(event) => set('from', event.target.value)} className="form-input" title="Dari tanggal" aria-label="Dari tanggal" />
                        <input type="date" value={form.to} onChange={(event) => set('to', event.target.value)} className="form-input" title="Sampai tanggal" aria-label="Sampai tanggal" />
                        <label className="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2">
                            <input type="checkbox" checked={form.sbg_missing} onChange={(event) => set('sbg_missing', event.target.checked)} className="rounded border-slate-300 text-brand-600" /> Hanya yang SBG belum diisi
                        </label>
                    </div>
                )}
            </form>

            {/* Ponsel: daftar kartu agar tidak perlu menggeser tabel ke samping. */}
            <div className="card mt-4 divide-y divide-slate-100 overflow-hidden sm:hidden">
                {submissions.data.length === 0 && <p className="px-4 py-12 text-center text-sm text-slate-500">Tidak ada arsip yang cocok dengan pencarian.</p>}
                {submissions.data.map((submission) => (
                    <div key={submission.id} className="px-4 py-3.5">
                        <div className="flex items-start justify-between gap-3">
                            <NumberLink submission={submission} className="min-w-0 truncate text-sm font-semibold text-brand-700" />
                            <StatusBadge status={submission.status} />
                        </div>
                        <p className="mt-1 font-medium text-slate-800">{submission.customer}</p>
                        <p className="text-xs text-slate-500">{submission.perihal}</p>
                        <p className="text-xs text-slate-500">
                            {submission.branch} ({submission.company}) · selesai {submission.finished} · {submission.downloads} unduhan
                        </p>
                        <div className="mt-2 flex items-center justify-between gap-3">
                            <SbgCell submission={submission} empty={null} />
                            <a href={submission.downloadUrl} download className="btn btn-secondary btn-sm">
                                Unduh PDF
                            </a>
                        </div>
                    </div>
                ))}
            </div>

            <div className="card mt-4 hidden overflow-hidden sm:block">
                <div className="overflow-x-auto">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>Nasabah</th>
                                <th>Cabang</th>
                                <th>Status</th>
                                <th>SBG</th>
                                <th>Selesai</th>
                                <th>Unduhan</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {submissions.data.length === 0 && (
                                <tr>
                                    <td colSpan={8} className="py-14 text-center text-sm text-slate-500">
                                        Tidak ada arsip yang cocok dengan pencarian.
                                    </td>
                                </tr>
                            )}
                            {submissions.data.map((submission) => (
                                <tr key={submission.id} className="hover:bg-slate-50">
                                    <td className="font-semibold whitespace-nowrap">
                                        <NumberLink submission={submission} className="text-brand-700 hover:underline" />
                                    </td>
                                    <td>
                                        {submission.customer}
                                        <p className="text-xs text-slate-500">{submission.perihal}</p>
                                    </td>
                                    <td className="whitespace-nowrap">
                                        {submission.branch}
                                        <p className="text-xs text-slate-500">{submission.company}</p>
                                    </td>
                                    <td>
                                        <StatusBadge status={submission.status} />
                                    </td>
                                    <td className="whitespace-nowrap">
                                        <SbgCell submission={submission} empty={<span className="text-xs text-slate-400">-</span>} />
                                    </td>
                                    <td className="text-xs whitespace-nowrap text-slate-500">{submission.finished}</td>
                                    <td className="text-center text-xs">{submission.downloads}</td>
                                    <td className="text-right whitespace-nowrap">
                                        <a href={submission.downloadUrl} download className="btn btn-secondary btn-sm">
                                            Unduh PDF
                                        </a>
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
            <SbgModal />
        </AppLayout>
    );
}
