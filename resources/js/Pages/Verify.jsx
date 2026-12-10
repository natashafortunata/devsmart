import { Head } from '@inertiajs/react';

/** Halaman publik hasil scan barcode/QR tanda tangan; tidak memerlukan login. */
export default function Verify({ signature }) {
    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-100 p-4">
            <Head title="Verifikasi tanda tangan" />
            <div className="w-full max-w-md">
                <p className="mb-4 text-center text-sm font-semibold tracking-widest text-brand-700 uppercase">SMART · Verifikasi tanda tangan</p>
                {signature ? (
                    <div className="card overflow-hidden">
                        <div className="flex items-center gap-3 bg-emerald-600 px-6 py-4 text-white">
                            <svg className="h-8 w-8" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z" />
                            </svg>
                            <div>
                                <p className="text-lg font-bold">Tanda tangan valid</p>
                                <p className="text-sm text-emerald-100">Tercatat di sistem SMART</p>
                            </div>
                        </div>
                        <div className="p-6">
                            {signature.image && (
                                <div className="keep-white flex h-28 items-center justify-center rounded-2xl border border-slate-200 bg-white">
                                    <img src={signature.image} alt="Tanda tangan" className="max-h-24" />
                                </div>
                            )}
                            <dl className="mt-5 space-y-3 text-sm">
                                {signature.details.map((item) => (
                                    <div key={item.label} className="flex justify-between gap-4 border-b border-slate-100 pb-2">
                                        <dt className="text-slate-500">{item.label}</dt>
                                        <dd className="text-right font-semibold">{item.value}</dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                    </div>
                ) : (
                    <div className="card overflow-hidden">
                        <div className="flex items-center gap-3 bg-rose-600 px-6 py-4 text-white">
                            <svg className="h-8 w-8" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                                <path strokeLinecap="round" d="M6 6l12 12M18 6L6 18" />
                            </svg>
                            <p className="text-lg font-bold">Tanda tangan tidak valid</p>
                        </div>
                        <p className="p-6 text-sm text-slate-600">Kode verifikasi tidak ditemukan. Dokumen mungkin bukan hasil SMART atau sudah diubah.</p>
                    </div>
                )}
            </div>
        </div>
    );
}
