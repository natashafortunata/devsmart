import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Pagination } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx, formatNumber } from '../../lib/format';

const row = 'grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:gap-4';

function Values({ lines }) {
    return (
        <td className="max-w-xs min-w-52 font-mono text-[11px] break-words text-slate-600">
            {lines.length === 0 ? <span className="text-slate-400">-</span> : lines.map((line, index) => <div key={index}>{line}</div>)}
        </td>
    );
}

export default function Audit({ logs, filters, period, actions, today, exportUrl }) {
    const { errors } = usePage().props;
    const [form, setForm] = useState(filters);
    const set = (key) => (event) => setForm((current) => ({ ...current, [key]: event.target.value }));

    // Tanggal selalu dikirim (boleh kosong) agar "kosongkan keduanya" berarti semua tanggal, bukan kembali ke hari ini.
    const search = (event) => {
        event.preventDefault();
        const query = { from: form.from, to: form.to };
        ['username', 'description', 'action'].forEach((key) => {
            if (form[key]) {
                query[key] = form[key];
            }
        });
        router.get('/master/log-audit', query, { preserveState: true });
    };

    return (
        <AppLayout title="Log audit" subtitle="Seluruh aktivitas user: membuka menu (VIEW), menambah (CREATE), mengubah (UPDATE), menghapus (DELETE), serta masuk dan keluar aplikasi">
            {/* Filter disusun menurun: label di kiri, isian di kanan (di ponsel label di atas isian). */}
            <form onSubmit={search} className="card p-5">
                <h2 className="text-sm font-semibold text-slate-800">Filter</h2>
                <div className="mt-4 max-w-3xl space-y-4">
                    <div className={cx(row, 'sm:items-start')}>
                        <span className="form-label sm:mb-0 sm:pt-2.5">Tanggal</span>
                        <div>
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <input type="date" max={today} value={form.from} onChange={set('from')} aria-label="Tanggal mulai" className="form-input sm:w-48" />
                                <span className="text-sm text-slate-500">s/d</span>
                                <input type="date" max={today} value={form.to} onChange={set('to')} aria-label="Tanggal sampai dengan" className="form-input sm:w-48" />
                            </div>
                            {errors.from && <p className="mt-1 text-xs font-medium text-rose-600">{errors.from}</p>}
                            {errors.to && <p className="mt-1 text-xs font-medium text-rose-600">{errors.to}</p>}
                            <p className="mt-1 text-xs text-slate-500">Isi tanggal mulai saja untuk melihat sejak tanggal itu. Kosongkan keduanya untuk melihat semua tanggal.</p>
                        </div>
                    </div>
                    <label className={cx(row, 'sm:items-center')}>
                        <span className="form-label sm:mb-0">Username</span>
                        <input value={form.username} onChange={set('username')} placeholder="Cari username" className="form-input" />
                    </label>
                    <label className={cx(row, 'sm:items-center')}>
                        <span className="form-label sm:mb-0">Deskripsi aktivitas</span>
                        <input value={form.description} onChange={set('description')} placeholder="Mis. Pengajuan, Master Cabang" className="form-input" />
                    </label>
                    <label className={cx(row, 'sm:items-center')}>
                        <span className="form-label sm:mb-0">Aksi</span>
                        <select value={form.action} onChange={set('action')} className="form-input">
                            <option value="">Semua aksi</option>
                            {actions.map((action) => (
                                <option key={action.value} value={action.value}>
                                    {action.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <div className="flex flex-wrap items-center gap-2 sm:pl-[calc(11rem+1rem)]">
                        <button type="submit" className="btn btn-primary">
                            Cari
                        </button>
                        <Link href="/master/log-audit" className="btn btn-secondary" onClick={() => setForm({ from: '', to: '', username: '', description: '', action: '' })}>
                            Hari ini
                        </Link>
                        <Link href="/master/log-audit?from=&to=" className="btn btn-secondary">
                            Semua tanggal
                        </Link>
                    </div>
                </div>
            </form>

            <div className="card mt-4 overflow-hidden">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-800">Daftar log aktivitas user</h2>
                        <p className="text-xs text-slate-500">
                            {formatNumber(logs.total)} aktivitas · {period}
                            {filters.username && ` · username "${filters.username}"`}
                        </p>
                    </div>
                    <a href={exportUrl} className="btn btn-secondary btn-sm">
                        Unduh Excel
                    </a>
                </div>
                <div className="overflow-x-auto">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Deskripsi aktivitas</th>
                                <th>User</th>
                                <th>Aksi</th>
                                <th>Data lama</th>
                                <th>Data baru</th>
                                <th>Alamat IP</th>
                                <th>Tanggal dan waktu</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {logs.data.length === 0 && (
                                <tr>
                                    <td colSpan={7} className="py-10 text-center text-sm text-slate-500">
                                        Tidak ada aktivitas yang cocok dengan filter.
                                    </td>
                                </tr>
                            )}
                            {logs.data.map((log) => (
                                <tr key={log.id} className="align-top">
                                    <td className="min-w-56">
                                        {log.description}
                                        {log.adminOnly && <span className="badge ml-1 bg-rose-50 text-rose-700 ring-rose-200">Khusus Administrator</span>}
                                        {log.subject && <p className="text-xs text-slate-500">Data: {log.subject}</p>}
                                        {log.request && <p className="font-mono text-[11px] text-slate-400">{log.request}</p>}
                                    </td>
                                    <td className="whitespace-nowrap">
                                        <span className="font-medium">{log.username}</span>
                                        {log.user && <p className="text-xs text-slate-500">{log.user}</p>}
                                    </td>
                                    <td>
                                        <span className={cx('badge', log.action.classes)}>{log.action.label}</span>
                                    </td>
                                    <Values lines={log.oldValues} />
                                    <Values lines={log.newValues} />
                                    <td className="font-mono text-xs whitespace-nowrap">{log.ip}</td>
                                    <td className="text-xs whitespace-nowrap">{log.time}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={logs} />
            </div>
        </AppLayout>
    );
}
