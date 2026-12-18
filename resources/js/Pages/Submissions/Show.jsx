import { Link } from '@inertiajs/react';
import { useRef, useState } from 'react';
import NoteModal from '../../Components/NoteModal';
import SbgModal, { SbgTrigger } from '../../Components/SbgModal';
import SignatureModal from '../../Components/SignatureModal';
import { StatusBadge, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit, sendAction } from '../../lib/forms';
import { cx } from '../../lib/format';

function Tabs({ tab, setTab, attachmentCount }) {
    const tabs = [
        ['detail', 'Detail'],
        ['lampiran', `Lampiran (${attachmentCount})`],
        ['tanda-tangan', 'Tanda tangan'],
        ['riwayat', 'Riwayat'],
    ];
    return (
        <div className="mb-4 grid grid-cols-2 gap-1 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200 sm:flex">
            {tabs.map(([key, label]) => (
                <button key={key} type="button" onClick={() => setTab(key)} className={cx('rounded-xl px-3 py-2 text-sm font-semibold sm:flex-1', tab === key ? 'bg-brand-600 text-white shadow' : 'text-slate-600 hover:bg-slate-50')}>
                    {label}
                </button>
            ))}
        </div>
    );
}

function RouteCard({ route }) {
    return (
        <div className="card mt-6 p-5 sm:p-6">
            <h3 className="font-semibold text-slate-900">Rute approval</h3>
            <ol className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <li className="relative rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                    <p className="text-xs font-semibold text-emerald-700 uppercase">Lembar 1 · Pengaju</p>
                    <p className="mt-1 font-semibold">Kepala Cabang</p>
                    <p className="text-sm text-slate-600">{route.submitter.name}</p>
                    <p className="mt-1 text-xs text-slate-500">{route.submitter.signedAt}</p>
                </li>
                {route.steps.map((step) => (
                    <li key={step.id} className={cx('relative rounded-2xl border p-4', step.isCurrent ? 'border-amber-300 bg-amber-50 ring-2 ring-amber-100' : 'border-slate-200')}>
                        <div className="flex items-start justify-between gap-2">
                            <p className="text-xs font-semibold text-slate-500 uppercase">
                                Lembar {step.sheet} · Level {step.level}
                            </p>
                            <span className={cx('rounded-full px-2 py-0.5 text-[11px] font-semibold', step.badgeClass)}>{step.badge}</span>
                        </div>
                        <p className="mt-1 font-semibold">{step.role}</p>
                        <p className="text-sm text-slate-600">{step.official}</p>
                        {step.decidedAt && <p className="mt-1 text-xs text-slate-500">{step.decidedAt}</p>}
                        {step.note && <p className="mt-2 rounded-lg bg-slate-50 p-2 text-xs text-slate-600">“{step.note}”</p>}
                        {step.isWetSignature && <p className="mt-2 text-xs text-gold-600">Admin meminta tanda tangan basah setelah persetujuan Holding, lalu mengunggah hasil pindainya.</p>}
                    </li>
                ))}
            </ol>
        </div>
    );
}

function DetailTab({ submission, setTab }) {
    return (
        <div className="space-y-6">
            <div className="card p-5 sm:p-6">
                <h3 className="font-semibold text-slate-900">Data transaksi dan deviasi</h3>
                <dl className="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    {submission.details.map((item) => (
                        <div key={item.label}>
                            <dt className="text-xs text-slate-500">{item.label}</dt>
                            <dd className="font-medium text-slate-800">{item.value}</dd>
                        </div>
                    ))}
                </dl>
                <h4 className="mt-5 text-sm font-semibold text-slate-900">Barang jaminan ({submission.collaterals.length})</h4>
                <div className="mt-2 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th className="w-10">No</th>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Kategori</th>
                                <th>Karatase</th>
                                <th>Berat kotor / bersih</th>
                                <th className="text-right">Taksiran</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {submission.collaterals.map((item, index) => (
                                <tr key={item.id}>
                                    <td>{index + 1}</td>
                                    <td className="font-medium text-slate-800">
                                        {item.description}
                                        {item.hpsPrice && <p className="text-xs font-normal text-slate-500">Harga HPS saat pengajuan {item.hpsPrice} per unit</p>}
                                    </td>
                                    <td className="whitespace-nowrap">{item.quantity}</td>
                                    <td className="text-xs">{item.category}</td>
                                    <td>{item.karat}</td>
                                    <td className="whitespace-nowrap">{item.weight}</td>
                                    <td className="text-right">{item.appraisal}</td>
                                </tr>
                            ))}
                            <tr className="bg-slate-50">
                                <td colSpan={6} className="text-right text-xs text-slate-500">
                                    Total taksiran · STLE {submission.stle} (Master STLE)
                                </td>
                                <td className="text-right font-semibold text-slate-900">{submission.appraisal}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div className="mt-5 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Default</th>
                                <th>Diajukan</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {submission.components.map((row) => (
                                <tr key={row.label}>
                                    <td>{row.label}</td>
                                    <td>{row.normal}</td>
                                    <td className="font-semibold">
                                        {row.requested}
                                        {row.note && <span className="ml-1 text-xs font-normal text-slate-500">{row.note}</span>}
                                    </td>
                                    <td>
                                        {row.remark}
                                        {row.linkToAttachments && (
                                            <>
                                                {' · '}
                                                <button type="button" onClick={() => setTab('lampiran')} className="text-brand-700 hover:underline">
                                                    rincian di lampiran
                                                </button>
                                            </>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {submission.existingFacility.length > 0 && (
                <div className="card p-5 sm:p-6">
                    <h3 className="font-semibold text-slate-900">Fasilitas eksisting</h3>
                    <dl className="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                        {submission.existingFacility.map((item) => (
                            <div key={item.label}>
                                <dt className="text-xs text-slate-500">{item.label}</dt>
                                <dd className="font-medium">{item.value}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            )}

            <div className="card p-5 sm:p-6">
                <h3 className="font-semibold text-slate-900">Alasan pengajuan</h3>
                <ol className="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                    {submission.reasons.length === 0 && <li className="text-slate-400">Belum diisi</li>}
                    {submission.reasons.map((reason, index) => (
                        <li key={index} className="whitespace-pre-line">
                            {reason}
                        </li>
                    ))}
                </ol>
            </div>
        </div>
    );
}

/** Unggah lampiran: beberapa berkas sekaligus, dicek ukurannya sebelum dikirim. */
function UploadForm({ submission }) {
    const [dragging, setDragging] = useState(false);
    const [names, setNames] = useState([]);
    const [error, setError] = useState('');
    const input = useRef(null);
    const { processing, submit } = useFormSubmit();

    const check = (fileList) => {
        const files = Array.from(fileList);
        const megabytes = (bytes) => Math.floor(bytes / 1024 / 1024);
        const tooBig = files.filter((file) => file.size > submission.maxFileBytes).map((file) => file.name);
        const total = files.reduce((sum, file) => sum + file.size, 0);
        setNames(files.map((file) => file.name));
        if (tooBig.length > 0) {
            setError(`Melebihi ${megabytes(submission.maxFileBytes)} MB: ${tooBig.join(', ')}. Perkecil atau pilih berkas lain.`);
        } else if (total > submission.maxRequestBytes) {
            setError(`Total ${megabytes(total)} MB melebihi batas satu kali unggah (${megabytes(submission.maxRequestBytes)} MB). Unggah berkas secara bertahap.`);
        } else {
            setError('');
        }
    };

    const send = (event) => {
        if (error !== '') {
            event.preventDefault();
            return;
        }
        submit(event, {
            url: submission.uploadUrl,
            onSuccess: () => {
                setNames([]);
                if (input.current) {
                    input.current.value = '';
                }
            },
        });
    };

    return (
        <form onSubmit={send} className="mt-6 rounded-2xl bg-slate-50 p-4">
            <p className="text-sm font-semibold">Unggah lampiran</p>
            <p className="form-hint mt-0.5">Boleh memilih beberapa berkas sekaligus. Foto barang jaminan lebih dari satu dicetak bersama dalam satu lembar lampiran PDF.</p>
            <div className="mt-3 grid gap-3 sm:grid-cols-3">
                <select name="type" className="form-input" aria-label="Jenis lampiran">
                    {submission.attachmentTypes.map((type) => (
                        <option key={type.value} value={type.value}>
                            {type.label}
                        </option>
                    ))}
                </select>
                <label
                    onDragOver={(event) => {
                        event.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={(event) => {
                        event.preventDefault();
                        setDragging(false);
                        if (input.current) {
                            input.current.files = event.dataTransfer.files;
                        }
                        check(event.dataTransfer.files);
                    }}
                    className={cx('flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-3 py-3 text-center text-xs text-slate-500 sm:col-span-2', dragging ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-white')}
                >
                    <input ref={input} type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" className="hidden" onChange={(event) => check(event.target.files)} />
                    {names.length === 0 ? (
                        <span>
                            Tarik berkas ke sini atau <span className="font-semibold text-brand-600">pilih berkas</span> (JPG, PNG, PDF, maks. 10 MB per berkas)
                        </span>
                    ) : (
                        <span className="font-medium text-slate-700">{names.join(', ')}</span>
                    )}
                </label>
            </div>
            {error && <p className="mt-2 text-xs font-medium text-rose-600">{error}</p>}
            <div className="mt-3 text-right">
                <SubmitButton processing={processing} className="btn btn-primary btn-sm" disabled={error !== ''}>
                    Unggah
                </SubmitButton>
            </div>
        </form>
    );
}

function AttachmentsTab({ submission, canEdit }) {
    return (
        <div className="card p-5 sm:p-6">
            {submission.activeLoans.length > 0 && (
                <div className="mb-6">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h3 className="text-sm font-semibold text-slate-900">Rincian pinjaman aktif nasabah (One Obligor)</h3>
                        {submission.isOneObligor && <span className="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Deviasi One Obligor</span>}
                    </div>
                    <div className="mt-2 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                        <table className="table-base">
                            <thead>
                                <tr>
                                    <th className="w-10">No</th>
                                    <th>Tanggal pencairan</th>
                                    <th>Nomor SBG</th>
                                    <th className="text-right">Nominal pinjaman</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {submission.activeLoans.map((loan, index) => (
                                    <tr key={loan.id}>
                                        <td>{index + 1}</td>
                                        <td className="whitespace-nowrap">{loan.date}</td>
                                        <td className="font-medium text-slate-800">{loan.sbg}</td>
                                        <td className="text-right">{loan.amount}</td>
                                    </tr>
                                ))}
                                <tr className="bg-slate-50">
                                    <td colSpan={3} className="text-right text-xs text-slate-500">
                                        Total pinjaman aktif · batas One Obligor {submission.oneObligorLimit}
                                    </td>
                                    <td className="text-right font-semibold text-slate-900">{submission.activeLoansTotal}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            )}
            <div className="grid gap-3 sm:grid-cols-2">
                {submission.attachmentGroups.map((group) => (
                    <div key={group.value} className={cx('rounded-2xl border p-4', group.required && group.files.length === 0 ? 'border-amber-300 bg-amber-50/50' : 'border-slate-200')}>
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-sm font-semibold">{group.label}</p>
                            <span className={cx('text-[11px] font-semibold', group.required ? 'text-rose-600' : 'text-slate-400')}>{group.required ? 'Wajib' : 'Opsional'}</span>
                        </div>
                        {group.isPhoto && <p className="mt-0.5 text-[11px] text-slate-500">Boleh lebih dari satu foto{group.files.length > 1 ? ` (${group.files.length} foto)` : ''}; semua dicetak dalam satu lembar lampiran.</p>}
                        <ul className="mt-2 space-y-1.5">
                            {group.files.length === 0 && <li className="text-xs text-slate-400">Belum ada berkas</li>}
                            {group.files.map((file) => (
                                <li key={file.id} className="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">
                                    <a href={file.url} target="_blank" rel="noreferrer" className="truncate font-medium text-brand-700 hover:underline">
                                        {file.name}
                                    </a>
                                    {canEdit && (
                                        <button type="button" className="text-slate-400 hover:text-rose-600" title="Hapus lampiran" onClick={() => sendAction(file.destroyUrl, { method: 'delete', confirm: 'Hapus lampiran ini?' })}>
                                            &times;
                                        </button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </div>
            {canEdit && <UploadForm submission={submission} />}
        </div>
    );
}

function SignaturesTab({ signatures }) {
    return (
        <div className="card p-5 sm:p-6">
            <div className="grid gap-4 sm:grid-cols-2">
                {signatures.length === 0 && <p className="text-sm text-slate-500">Belum ada tanda tangan.</p>}
                {signatures.map((signature) => (
                    <div key={signature.id} className="flex gap-4 rounded-2xl border border-slate-200 p-4">
                        {signature.qr && <img src={signature.qr} alt="QR verifikasi" className="h-20 w-20 rounded-lg border border-slate-200" />}
                        <div className="min-w-0 text-sm">
                            <p className="font-semibold">{signature.name}</p>
                            <p className="text-xs text-slate-500">
                                {signature.position} · {signature.action}
                            </p>
                            <p className="text-xs text-slate-500">{signature.signedAt}</p>
                            <a href={signature.verifyUrl} target="_blank" rel="noreferrer" className="mt-1 inline-block text-xs font-semibold text-brand-600 hover:underline">
                                Halaman verifikasi →
                            </a>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

function HistoryTab({ logs }) {
    return (
        <div className="card p-5 sm:p-6">
            <ol className="relative space-y-5 border-l-2 border-slate-200 pl-6">
                {logs.map((log) => (
                    <li key={log.id}>
                        <span className="absolute -left-[9px] mt-1 h-4 w-4 rounded-full border-2 border-white bg-brand-500" />
                        <p className="text-sm font-semibold">{log.label}</p>
                        <p className="text-xs text-slate-500">
                            {log.user} · {log.time}
                        </p>
                        {log.note && <p className="mt-1 text-sm text-slate-600">{log.note}</p>}
                    </li>
                ))}
            </ol>
        </div>
    );
}

function WetSignatureCard({ wet, isAdmin }) {
    const { processing, submit } = useFormSubmit();
    return (
        <div className="card border-gold-500/40 p-5">
            <h3 className="font-semibold text-slate-900">Tanda tangan basah Direktur PT {wet.companyCode}</h3>
            <p className="mt-1 text-xs text-slate-500">Admin mencetak lembar 1, meminta tanda tangan basah, memindainya secara manual, lalu mengunggah hasilnya.</p>
            {wet.downloadUrl && (
                <>
                    <a href={wet.downloadUrl} download className="btn btn-secondary mt-3 w-full">
                        Unduh lembar 1 bertanda tangan basah
                    </a>
                    <p className="mt-1 text-xs text-slate-500">Diunggah {wet.uploadedAt}</p>
                </>
            )}
            {isAdmin && (
                <form onSubmit={(event) => submit(event, { url: wet.uploadUrl, onSuccess: () => event.target.reset?.() })} className="mt-3 space-y-2">
                    <input
                        type="file"
                        name="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        aria-label="Hasil pindai tanda tangan basah"
                        className="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700"
                    />
                    <p className="form-hint">PDF, JPG, atau PNG, maks. 10 MB.</p>
                    <SubmitButton processing={processing} className="btn btn-primary w-full">
                        {wet.downloadUrl ? 'Ganti hasil pindai' : 'Unggah hasil pindai'}
                    </SubmitButton>
                </form>
            )}
        </div>
    );
}

export default function SubmissionShow({ submission, route, actionableStep, missing, canEdit, canSubmit, canUpdateSbg, isTeller, isAdmin, signature }) {
    const [tab, setTab] = useState('detail');

    return (
        <AppLayout title={submission.title} subtitle={submission.subtitle}>
            {/* Header */}
            <div className="card p-5 sm:p-6">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <StatusBadge status={submission.status} />
                            {submission.deviations.map((label) => (
                                <span key={label} className="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">
                                    {label}
                                </span>
                            ))}
                            {submission.needsSbg && <span className="badge bg-amber-50 text-amber-700 ring-amber-300">SBG belum diisi</span>}
                            {submission.needsWetSignatureUpload && <span className="badge bg-gold-50 text-gold-600 ring-gold-500/40">Menunggu scan tanda tangan basah</span>}
                        </div>
                        <h2 className="mt-2 text-xl font-bold text-slate-900">{submission.perihal}</h2>
                        <p className="mt-1 text-sm text-slate-500">
                            Dibuat {submission.createdBy} · {submission.createdAt}
                            {submission.submittedAt && ` · Diajukan ${submission.submittedAt}`}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <a href={submission.pdfUrl} target="_blank" rel="noreferrer" className="btn btn-secondary">
                            <svg className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            Pratinjau PDF
                        </a>
                        {submission.finalPdfUrl && (
                            <a href={submission.finalPdfUrl} download className="btn btn-primary">
                                Unduh PDF final
                            </a>
                        )}
                        {canEdit && (
                            <Link href={submission.editUrl} className="btn btn-secondary">
                                Ubah data
                            </Link>
                        )}
                        {canSubmit &&
                            (missing.length === 0 ? (
                                <SignatureModal
                                    action={submission.submitUrl}
                                    title="Ajukan dan tanda tangani"
                                    button="Ajukan pengajuan"
                                    allowDraw
                                    signature={signature}
                                    description="Tanda tangan dan kata sandi Anda menjadi persetujuan sebagai pengaju (Diajukan oleh). Pakai tanda tangan tersimpan atau gambar langsung."
                                />
                            ) : (
                                <button type="button" className="btn btn-primary" disabled title="Lengkapi kekurangan terlebih dahulu">
                                    Ajukan pengajuan
                                </button>
                            ))}
                        {canEdit && submission.isDraft && (
                            <button type="button" className="btn btn-secondary text-rose-600" onClick={() => sendAction(submission.destroyUrl, { method: 'delete', confirm: 'Batalkan draf ini?' })}>
                                Batalkan draf
                            </button>
                        )}
                    </div>
                </div>

                {submission.isEditable && missing.length > 0 && (
                    <div className="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                        <p className="text-sm font-semibold text-amber-800">Belum dapat diajukan. Lengkapi dulu:</p>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-800">
                            {missing.map((item) => (
                                <li key={item}>{item}</li>
                            ))}
                        </ul>
                    </div>
                )}
                {isTeller && submission.isEditable && <p className="mt-4 rounded-2xl bg-brand-50 p-3 text-sm text-brand-800">Teller hanya dapat membuat dan mengubah draf. Kepala Cabang yang memeriksa dan mengajukan.</p>}
            </div>

            {/* Approver membaca isi pengajuan dulu; tombol keputusan sengaja diletakkan di bagian bawah halaman. */}
            {actionableStep && (
                <p className="mt-6 rounded-2xl border border-amber-200 bg-amber-50/60 px-4 py-3 text-sm text-amber-800">
                    Pengajuan ini menunggu keputusan Anda sebagai {actionableStep.role}. Baca detail, lampiran, dan rute approval terlebih dahulu; tombol <strong>Setujui</strong>, <strong>Kembalikan</strong>, dan <strong>Tolak</strong> ada di bagian bawah halaman.
                </p>
            )}

            {route && <RouteCard route={route} />}

            <div className="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div className="xl:col-span-2">
                    <Tabs tab={tab} setTab={setTab} attachmentCount={submission.attachmentCount} />
                    {tab === 'detail' && <DetailTab submission={submission} setTab={setTab} />}
                    {tab === 'lampiran' && <AttachmentsTab submission={submission} canEdit={canEdit} />}
                    {tab === 'tanda-tangan' && <SignaturesTab signatures={submission.signatures} />}
                    {tab === 'riwayat' && <HistoryTab logs={submission.logs} />}
                </div>

                {/* Panel kanan */}
                <div className="space-y-6">
                    <div className="card p-5">
                        <h3 className="font-semibold text-slate-900">Ringkasan</h3>
                        <dl className="mt-3 space-y-2 text-sm">
                            {submission.summary.map((item) => (
                                <div key={item.label} className="flex justify-between gap-3">
                                    <dt className="text-slate-500">{item.label}</dt>
                                    <dd className={cx('text-right', item.strong && 'font-semibold')}>{item.value}</dd>
                                </div>
                            ))}
                        </dl>
                    </div>

                    {submission.isApproved && (
                        <div className="card p-5">
                            <h3 className="font-semibold text-slate-900">Nomor SBG</h3>
                            <p className="mt-1 text-xs text-slate-500">Diisi setelah transaksi diinput ke core system, agar SBG mudah dicocokkan dengan pengajuan ini.</p>
                            {submission.sbgNumber && (
                                <>
                                    <p className="mt-3 rounded-xl bg-emerald-50 px-3 py-2 font-mono text-sm font-semibold text-emerald-800">{submission.sbgNumber}</p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        Oleh {submission.sbgUpdatedBy} · {submission.sbgUpdatedAt}
                                    </p>
                                </>
                            )}
                            {canUpdateSbg ? (
                                <>
                                    <SbgTrigger sbg={submission.sbg} className={cx('btn mt-3 w-full justify-center', submission.sbgNumber ? 'btn-secondary' : 'btn-primary')}>
                                        {submission.sbgNumber ? 'Ubah Nomor SBG' : 'Isi Nomor SBG'}
                                    </SbgTrigger>
                                    <SbgModal />
                                </>
                            ) : (
                                !submission.sbgNumber && <p className="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-700">SBG belum diisi oleh cabang.</p>
                            )}
                        </div>
                    )}

                    {submission.wetSignature && <WetSignatureCard wet={submission.wetSignature} isAdmin={isAdmin} />}
                </div>
            </div>

            {/* Panel keputusan approver: di bawah isi pengajuan agar dibaca terlebih dahulu. */}
            {actionableStep && (
                <div className="card mt-6 border-amber-300 bg-amber-50/60 p-5 sm:p-6">
                    <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p className="text-sm font-semibold text-amber-800">Menunggu keputusan Anda sebagai {actionableStep.role}</p>
                            <p className="mt-1 text-sm text-slate-600">Setujui dengan tanda tangan tersimpan dan kata sandi. Kembalikan untuk revisi dan Tolak tidak memerlukan kata sandi.</p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <NoteModal
                                action={actionableStep.returnUrl}
                                title="Kembalikan untuk revisi"
                                button="Kembalikan"
                                buttonClass="btn btn-warning"
                                label="Catatan revisi untuk cabang"
                                description="Pengajuan kembali ke Kepala Cabang. Setelah diajukan ulang, approval dimulai lagi dari level 1."
                            />
                            <NoteModal action={actionableStep.rejectUrl} title="Tolak pengajuan" button="Tolak" buttonClass="btn btn-danger" label="Alasan penolakan" description="Penolakan menghentikan pengajuan dan langsung diarsipkan." />
                            <SignatureModal
                                action={actionableStep.approveUrl}
                                title="Setujui pengajuan"
                                button="Setujui"
                                buttonClass="btn btn-success"
                                signature={signature}
                                description="Tanda tangan tersimpan di profil Anda, barcode/QR, dan timestamp dicetak pada kolom persetujuan."
                            >
                                <div>
                                    <label className="form-label" htmlFor="approval-note">
                                        Catatan persetujuan (opsional)
                                    </label>
                                    <textarea id="approval-note" name="note" rows={2} className="form-input" />
                                </div>
                            </SignatureModal>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
