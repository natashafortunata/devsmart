import { Link, router, usePage } from '@inertiajs/react';
import SbgModal, { SbgTrigger } from '../Components/SbgModal';
import { CompanyLogo, Icon, StatusBadge } from '../Components/ui';
import AppLayout from '../Layouts/AppLayout';
import { cx } from '../lib/format';

export default function Dashboard({ cards, isApprover, pending, canCreate, isBranchUser, drafts, companySummary, recent, needsWetSignature, showSbgReminder, needsSbg, access }) {
    const { auth } = usePage().props;

    return (
        <AppLayout title="Dashboard" subtitle={`Selamat datang, ${auth.user.name}`}>
            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
                {cards.map((card) => (
                    <Link key={card.value} href={card.href} className={cx('group overflow-hidden rounded-2xl bg-gradient-to-br p-5 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md', card.color)}>
                        <p className="text-sm font-medium text-white/80">{card.label}</p>
                        <p className="mt-2 text-3xl font-bold">{card.count}</p>
                        <p className="mt-1 text-xs text-white/70 group-hover:text-white">Lihat daftar →</p>
                    </Link>
                ))}
            </div>

            <div className="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    {isApprover && (
                        <div className="card">
                            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                <div>
                                    <h2 className="font-semibold text-slate-900">Menunggu persetujuan Anda</h2>
                                    <p className="text-xs text-slate-500">Tidak ada batas waktu, tetapi pengajuan tidak dapat melewati level Anda.</p>
                                </div>
                                <Link href="/persetujuan" className="text-sm font-semibold text-brand-600 hover:underline">
                                    Semua
                                </Link>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {pending.length === 0 && <p className="px-5 py-10 text-center text-sm text-slate-500">Tidak ada pengajuan yang menunggu Anda. 🎉</p>}
                                {pending.map((step) => (
                                    <Link key={step.id} href={step.href} className="flex items-center gap-4 px-5 py-4 hover:bg-slate-50">
                                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                            <Icon className="h-5 w-5" strokeWidth={2}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 3" />
                                                <circle cx="12" cy="12" r="9" />
                                            </Icon>
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-semibold text-slate-800">{step.title}</span>
                                            <span className="block truncate text-xs text-slate-500">{step.detail}</span>
                                        </span>
                                        <span className="hidden text-xs text-slate-400 sm:block">{step.time}</span>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    )}

                    {canCreate && (
                        <div className="card">
                            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                                <div>
                                    <h2 className="font-semibold text-slate-900">Draf dan pengajuan perlu revisi</h2>
                                    {!isBranchUser && <p className="text-xs text-slate-500">Anda menggantikan Kepala Cabang lewat delegasi aktif.</p>}
                                </div>
                                <Link href="/pengajuan/create" className="btn btn-primary btn-sm">
                                    + Buat pengajuan
                                </Link>
                            </div>
                            <div className="divide-y divide-slate-100">
                                {drafts.length === 0 && <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada draf.</p>}
                                {drafts.map((draft) => (
                                    <Link key={draft.id} href={draft.href} className="flex items-center justify-between gap-4 px-5 py-3 hover:bg-slate-50">
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-semibold">{draft.customer}</span>
                                            <span className="block text-xs text-slate-500">Diubah {draft.updated}</span>
                                        </span>
                                        <StatusBadge status={draft.status} />
                                    </Link>
                                ))}
                            </div>
                        </div>
                    )}

                    {companySummary.length > 0 && (
                        <div className="card overflow-hidden">
                            <div className="border-b border-slate-100 px-5 py-4">
                                <h2 className="font-semibold text-slate-900">Ringkasan seluruh perusahaan</h2>
                                <p className="text-xs text-slate-500">Jumlah pengajuan per status untuk setiap perusahaan grup.</p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="table-base">
                                    <thead>
                                        <tr>
                                            <th>Perusahaan</th>
                                            {cards.map((card) => (
                                                <th key={card.value} className="text-center">
                                                    {card.label}
                                                </th>
                                            ))}
                                            {showSbgReminder && <th className="text-center">SBG belum diisi</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {companySummary.map((row) => (
                                            <tr key={row.company.id}>
                                                <td>
                                                    <div className="flex items-center gap-2">
                                                        <CompanyLogo company={row.company} className="h-7 w-7 text-[9px]" />
                                                        <span className="font-medium">{row.company.code}</span>
                                                    </div>
                                                </td>
                                                {cards.map((card) => (
                                                    <td key={card.value} className={cx('text-center', row.counts[card.value] > 0 ? 'font-semibold text-slate-800' : 'text-slate-300')}>
                                                        {row.counts[card.value]}
                                                    </td>
                                                ))}
                                                {showSbgReminder && <td className={cx('text-center', row.sbgMissing > 0 ? 'font-semibold text-amber-600' : 'text-slate-300')}>{row.sbgMissing}</td>}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    <div className="card">
                        <div className="border-b border-slate-100 px-5 py-4">
                            <h2 className="font-semibold text-slate-900">Aktivitas terbaru</h2>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="table-base">
                                <thead>
                                    <tr>
                                        <th>Nomor / nasabah</th>
                                        <th>Cabang</th>
                                        <th>Status</th>
                                        <th>Diperbarui</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {recent.length === 0 && (
                                        <tr>
                                            <td colSpan={4} className="py-8 text-center text-slate-500">
                                                Belum ada pengajuan.
                                            </td>
                                        </tr>
                                    )}
                                    {recent.map((item) => (
                                        <tr key={item.id} className="cursor-pointer hover:bg-slate-50" onClick={() => router.visit(item.href)}>
                                            <td>
                                                <p className="font-semibold text-slate-800">{item.number}</p>
                                                <p className="text-xs text-slate-500">{item.customer}</p>
                                            </td>
                                            <td>
                                                {item.branch}
                                                <p className="text-xs text-slate-500">{item.company}</p>
                                            </td>
                                            <td>
                                                <StatusBadge status={item.status} />
                                            </td>
                                            <td className="text-xs text-slate-500">{item.updated}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div className="space-y-6">
                    {needsWetSignature.length > 0 && (
                        <div className="card border-gold-500/40 bg-gold-50">
                            <div className="px-5 py-4">
                                <h2 className="font-semibold text-gold-600">Perlu tanda tangan basah</h2>
                                <p className="mt-1 text-xs text-slate-600">Cetak lembar 1, minta tanda tangan basah Direktur PT, lalu unggah hasil pindainya.</p>
                                <ul className="mt-3 space-y-2">
                                    {needsWetSignature.map((item) => (
                                        <li key={item.id}>
                                            <Link href={item.href} className="block rounded-xl bg-white px-3 py-2 text-sm font-medium hover:shadow">
                                                {item.number} <span className="text-xs text-slate-500">· {item.company}</span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    )}

                    {showSbgReminder && (
                        <div className="card">
                            <div className="px-5 py-4">
                                <h2 className="font-semibold text-slate-900">Nomor SBG belum diisi</h2>
                                <p className="mt-1 text-xs text-slate-500">Isi setelah transaksi diinput ke core system. Pengingat dikirim sehari sekali.</p>
                                <ul className="mt-3 space-y-2">
                                    {needsSbg.length === 0 && <li className="rounded-xl bg-slate-50 px-3 py-4 text-center text-sm text-slate-500">Semua nomor SBG sudah diisi.</li>}
                                    {needsSbg.map((item) => (
                                        <li key={item.id}>
                                            {item.sbg ? (
                                                <SbgTrigger sbg={item.sbg} className="flex w-full items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-left text-sm hover:bg-slate-50">
                                                    <span className="font-medium">{item.number}</span>
                                                    <span className="text-xs font-medium text-amber-600">Isi SBG</span>
                                                </SbgTrigger>
                                            ) : (
                                                <Link href={item.href} className="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                                    <span className="font-medium">{item.number}</span>
                                                    <span className="text-xs text-amber-600">SBG belum diisi</span>
                                                </Link>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    )}

                    <div className="card px-5 py-4 text-sm text-slate-600">
                        <h2 className="font-semibold text-slate-900">Akses Anda</h2>
                        <dl className="mt-3 space-y-2">
                            <div className="flex justify-between gap-4">
                                <dt className="text-slate-500">Peran</dt>
                                <dd className="text-right font-medium">{access.role}</dd>
                            </div>
                            <div className="flex justify-between gap-4">
                                <dt className="text-slate-500">Perusahaan</dt>
                                <dd className="text-right font-medium">{access.company}</dd>
                            </div>
                            <div className="flex justify-between gap-4">
                                <dt className="text-slate-500">Cakupan data</dt>
                                <dd className="text-right font-medium">{access.scope}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
            {showSbgReminder && <SbgModal />}
        </AppLayout>
    );
}
