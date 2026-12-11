import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import SbgModal, { SbgTrigger } from '../../Components/SbgModal';
import { Pagination, StatusBadge } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx, formatNumber } from '../../lib/format';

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

const row = 'grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:gap-4';
const emptyFilters = { from: '', to: '', number: '', company_id: '', area_id: '', branch_id: '', sbg: '' };

/**
 * Pilihan PT/area/cabang. Bila cakupan pengguna hanya satu pilihan (mis. user satu cabang), hanya pilihan itu yang tampil
 * tanpa "Semua ...".
 */
function ScopeSelect({ label, value, onChange, options, allLabel }) {
    const single = options.length === 1;
    return (
        <label className={cx(row, 'sm:items-center')}>
            <span className="form-label sm:mb-0">{label}</span>
            <select value={single ? options[0].id : value} onChange={(event) => onChange(event.target.value)} disabled={single} className="form-input disabled:bg-slate-50 disabled:text-slate-700">
                {!single && <option value="">{allLabel}</option>}
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                    </option>
                ))}
            </select>
        </label>
    );
}

export default function ArchiveIndex({ submissions, filters, companies, areas, branches, exportUrl }) {
    const { errors } = usePage().props;
    const [form, setForm] = useState(filters);
    const set = (key) => (event) => setForm((current) => ({ ...current, [key]: event.target.value }));

    // Area dan cabang mengikuti PT/area yang dipilih; pilihan yang tidak lagi cocok dikosongkan.
    const areaOptions = areas.filter((area) => !form.company_id || area.companyId === form.company_id);
    const branchOptions = branches.filter((branch) => (!form.company_id || branch.companyId === form.company_id) && (!form.area_id || branch.areaId === form.area_id));
    const setCompany = (companyId) =>
        setForm((current) => {
            const areaStillValid = !current.area_id || areas.some((area) => area.id === current.area_id && (!companyId || area.companyId === companyId));
            const branchStillValid = !current.branch_id || branches.some((branch) => branch.id === current.branch_id && (!companyId || branch.companyId === companyId));
            return { ...current, company_id: companyId, area_id: areaStillValid ? current.area_id : '', branch_id: branchStillValid ? current.branch_id : '' };
        });
    const setArea = (areaId) =>
        setForm((current) => {
            const branchStillValid = !current.branch_id || branches.some((branch) => branch.id === current.branch_id && (!areaId || branch.areaId === areaId));
            return { ...current, area_id: areaId, branch_id: branchStillValid ? current.branch_id : '' };
        });

    const search = (event) => {
        event.preventDefault();
        router.get('/arsip', Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')), { preserveState: true });
    };

    const reset = () => {
        setForm(emptyFilters);
        router.get('/arsip');
    };

    return (
        <AppLayout title="Arsip" subtitle="Pengajuan selesai (disetujui atau ditolak). Arsip disimpan paling lama 1 tahun setelah diunduh pengaju atau Teller.">
            {/* Filter disusun menurun: label di kiri, isian di kanan (di ponsel label di atas isian). */}
            <form onSubmit={search} className="card p-5">
                <h2 className="text-sm font-semibold text-slate-800">Filter</h2>
                <div className="mt-4 max-w-3xl space-y-4">
                    <div className={cx(row, 'sm:items-start')}>
                        <span className="form-label sm:mb-0 sm:pt-2.5">Tanggal pengajuan</span>
                        <div>
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <input type="date" value={form.from} onChange={set('from')} aria-label="Tanggal pengajuan mulai" className="form-input sm:w-48" />
                                <span className="text-sm text-slate-500">s/d</span>
                                <input type="date" value={form.to} onChange={set('to')} aria-label="Tanggal pengajuan sampai dengan" className="form-input sm:w-48" />
                            </div>
                            {errors.from && <p className="mt-1 text-xs font-medium text-rose-600">{errors.from}</p>}
                            {errors.to && <p className="mt-1 text-xs font-medium text-rose-600">{errors.to}</p>}
                            <p className="mt-1 text-xs text-slate-500">Isi tanggal mulai saja untuk melihat sejak tanggal itu. Kosongkan keduanya untuk melihat semua tanggal.</p>
                        </div>
                    </div>
                    <label className={cx(row, 'sm:items-center')}>
                        <span className="form-label sm:mb-0">Nomor pengajuan</span>
                        <input value={form.number} onChange={set('number')} placeholder="Mis. DEV/2612/A01002/001" className="form-input" />
                    </label>
                    <ScopeSelect label="Nama PT" value={form.company_id} onChange={setCompany} options={companies} allLabel="Semua PT" />
                    <ScopeSelect label="Nama area" value={form.area_id} onChange={setArea} options={areaOptions} allLabel="Semua area" />
                    <ScopeSelect label="Nama cabang" value={form.branch_id} onChange={(branchId) => setForm((current) => ({ ...current, branch_id: branchId }))} options={branchOptions} allLabel="Semua cabang" />
                    <label className={cx(row, 'sm:items-center')}>
                        <span className="form-label sm:mb-0">Nomor SBG</span>
                        <input value={form.sbg} onChange={set('sbg')} placeholder="Cari nomor SBG" className="form-input" />
                    </label>
                    <div className="flex flex-wrap items-center gap-2 sm:pl-[calc(11rem+1rem)]">
                        <button type="submit" className="btn btn-primary">
                            Cari
                        </button>
                        <button type="button" className="btn btn-secondary" onClick={reset}>
                            Reset
                        </button>
                    </div>
                </div>
            </form>

            <div className="card mt-4 overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-800">Daftar arsip</h2>
                        <p className="text-xs text-slate-500">{formatNumber(submissions.total)} pengajuan selesai</p>
                    </div>
                    <a href={exportUrl} className="btn btn-secondary btn-sm">
                        Unduh Excel
                    </a>
                </div>

                {/* Ponsel: daftar kartu agar tidak perlu menggeser tabel ke samping. */}
                <div className="divide-y divide-slate-100 sm:hidden">
                    {submissions.data.length === 0 && <p className="px-4 py-12 text-center text-sm text-slate-500">Tidak ada arsip yang cocok dengan filter.</p>}
                    {submissions.data.map((submission) => (
                        <div key={submission.id} className="px-4 py-3.5">
                            <div className="flex items-start justify-between gap-3">
                                <NumberLink submission={submission} className="min-w-0 truncate text-sm font-semibold text-brand-700" />
                                {!submission.isApproved && <StatusBadge status={submission.status} />}
                            </div>
                            <p className="mt-1 font-medium text-slate-800">{submission.customer}</p>
                            <p className="text-xs text-slate-500">
                                {submission.company} · {submission.area} · {submission.branch}
                            </p>
                            <p className="text-xs text-slate-500">
                                Diajukan {submission.submitted} · selesai {submission.finished} · {submission.downloads} unduhan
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

                <div className="hidden overflow-x-auto sm:block">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Tanggal pengajuan</th>
                                <th>Nama PT</th>
                                <th>Nama area</th>
                                <th>Nama cabang</th>
                                <th>Nomor pengajuan</th>
                                <th>Nama nasabah</th>
                                <th>Tanggal selesai</th>
                                <th>Nomor SBG</th>
                                <th>Jumlah unduhan</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {submissions.data.length === 0 && (
                                <tr>
                                    <td colSpan={10} className="py-14 text-center text-sm text-slate-500">
                                        Tidak ada arsip yang cocok dengan filter.
                                    </td>
                                </tr>
                            )}
                            {submissions.data.map((submission) => (
                                <tr key={submission.id} className="hover:bg-slate-50">
                                    <td className="text-xs whitespace-nowrap text-slate-600">{submission.submitted}</td>
                                    <td className="min-w-40">{submission.company}</td>
                                    <td className="whitespace-nowrap">{submission.area}</td>
                                    <td className="whitespace-nowrap">{submission.branch}</td>
                                    <td className="font-semibold whitespace-nowrap">
                                        <NumberLink submission={submission} className="text-brand-700 hover:underline" />
                                        {!submission.isApproved && (
                                            <div className="mt-1">
                                                <StatusBadge status={submission.status} />
                                            </div>
                                        )}
                                    </td>
                                    <td className="min-w-44">
                                        {submission.customer}
                                        <p className="text-xs text-slate-500">{submission.perihal}</p>
                                    </td>
                                    <td className="text-xs whitespace-nowrap text-slate-600">{submission.finished}</td>
                                    <td className="whitespace-nowrap">
                                        <SbgCell submission={submission} empty={<span className="text-xs text-slate-400">-</span>} />
                                    </td>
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
