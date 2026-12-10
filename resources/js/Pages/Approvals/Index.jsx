import { Link } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';

export default function ApprovalsIndex({ steps }) {
    return (
        <AppLayout title="Persetujuan" subtitle="Pengajuan yang menunggu keputusan Anda, termasuk dari delegasi aktif">
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {steps.length === 0 && (
                    <div className="card col-span-full px-6 py-16 text-center">
                        <p className="text-4xl">✅</p>
                        <p className="mt-3 font-semibold text-slate-700">Tidak ada pengajuan yang menunggu persetujuan Anda.</p>
                        <p className="mt-1 text-sm text-slate-500">Notifikasi akan muncul saat ada pengajuan baru di level Anda.</p>
                    </div>
                )}
                {steps.map((step) => (
                    <Link key={step.id} href={step.href} className="card group block p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                        <div className="flex items-center justify-between">
                            <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{step.role}</span>
                            <span className="text-xs text-slate-400">{step.submitted}</span>
                        </div>
                        <p className="mt-3 font-semibold text-slate-900">{step.number}</p>
                        <p className="text-sm text-slate-600">{step.customer}</p>
                        <div className="mt-3 flex flex-wrap gap-1">
                            {step.deviations.map((label) => (
                                <span key={label} className="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">
                                    {label}
                                </span>
                            ))}
                        </div>
                        <dl className="mt-4 grid grid-cols-2 gap-2 text-xs">
                            {[
                                ['Cabang', step.branch],
                                ['Pembiayaan diajukan', step.disbursement],
                                ['LTV diminta', step.ltv],
                                ['Pengaju', step.submitter],
                            ].map(([label, value]) => (
                                <div key={label}>
                                    <dt className="text-slate-500">{label}</dt>
                                    <dd className="font-medium">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        <p className="mt-4 text-sm font-semibold text-brand-600 group-hover:underline">Periksa dan putuskan →</p>
                    </Link>
                ))}
            </div>
        </AppLayout>
    );
}
