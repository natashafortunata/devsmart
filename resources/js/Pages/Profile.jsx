import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Icon, PasswordField, SubmitButton } from '../Components/ui';
import AppLayout from '../Layouts/AppLayout';
import { useFormSubmit } from '../lib/forms';
import { cx } from '../lib/format';
import { usePasswordChecks } from '../lib/password';

const TABS = [
    { key: 'profil', label: 'Profil', href: '/profil', icon: 'M15.5 7.5a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zM4.5 20a7.5 7.5 0 0115 0' },
    { key: 'tanda-tangan', label: 'Tanda Tangan', href: '/profil/tanda-tangan', icon: 'M3 17c3-6 5-9 6.5-9S10 13 11 13s2.5-4 4-4 1 5 2.5 5S21 12 21 12M3 21h18' },
    { key: 'kata-sandi', label: 'Kata Sandi', href: '/profil/kata-sandi', icon: 'M5 4h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5a1 1 0 011-1zm7 4v8m-3.5-6l7 4m0-4l-7 4' },
];

function ProfileTab({ user }) {
    const { errors } = usePage().props;
    const [name, setName] = useState(user.name);
    const { processing, submit } = useFormSubmit();

    return (
        <section className="card p-6">
            <div className="flex items-center gap-4">
                <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">{user.initials}</span>
                <div className="min-w-0">
                    <h2 className="text-base font-semibold text-slate-900">Informasi profil</h2>
                    <p className="text-sm text-slate-500">Perbarui nama Anda. Nama tersimpan ke data pengguna (Master Pengguna).</p>
                </div>
            </div>

            <form onSubmit={(event) => submit(event, { url: '/profil', method: 'put' })} className="mt-6 space-y-5">
                <div>
                    <label htmlFor="name" className="form-label">
                        Nama<span className="text-rose-500">*</span>
                    </label>
                    <input id="name" name="name" value={name} onChange={(event) => setName(event.target.value)} maxLength={255} autoComplete="name" required className="form-input" />
                    {errors.name && <p className="form-error">{errors.name}</p>}
                    <p className="form-hint">Tampil di menu, Master Pengguna, notifikasi, dan kolom tanda tangan pengajuan. Gambar tanda tangan diatur di menu Tanda Tangan.</p>
                </div>
                <div>
                    <label htmlFor="username" className="form-label">
                        Username
                    </label>
                    <input id="username" value={user.username} className="form-input" disabled />
                    <p className="form-hint">Username dipakai untuk masuk dan hanya dapat diubah Admin.</p>
                </div>
                <dl className="grid gap-x-6 gap-y-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                    {user.details.map((item) => (
                        <div key={item.label}>
                            <dt className="text-xs text-slate-500">{item.label}</dt>
                            <dd className="font-medium text-slate-800">{item.value}</dd>
                        </div>
                    ))}
                </dl>
                <SubmitButton processing={processing}>Simpan</SubmitButton>
            </form>
        </section>
    );
}

function SignatureTab({ signatureImage }) {
    const { errors } = usePage().props;
    const [preview, setPreview] = useState(null);
    const { processing, submit } = useFormSubmit();

    return (
        <form onSubmit={(event) => submit(event, { url: '/profil/tanda-tangan', onSuccess: () => setPreview(null) })} className="card space-y-5 p-6">
            <div>
                <h2 className="text-base font-semibold text-slate-900">Tanda tangan</h2>
                <p className="mt-1 text-sm text-slate-500">
                    Dipakai setiap kali Anda menyetujui pengajuan (bersama kata sandi). Pengaju juga dapat memakainya, atau tetap menggambar tanda tangan saat mengajukan. Dokumen yang sudah ditandatangani tidak berubah bila tanda tangan ini
                    diganti.
                </p>
            </div>
            <div className="keep-white flex h-36 items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-white p-3">
                {preview ? (
                    <img src={preview} className="max-h-full max-w-full" alt="Pratinjau tanda tangan baru" />
                ) : signatureImage ? (
                    <img src={signatureImage} className="max-h-full max-w-full" alt="Tanda tangan tersimpan" />
                ) : (
                    <p className="text-sm text-amber-700">Belum ada tanda tangan tersimpan.</p>
                )}
            </div>
            <div>
                <label className="form-label" htmlFor="signature_file">
                    {signatureImage ? 'Ganti tanda tangan' : 'Unggah tanda tangan'}
                </label>
                <input
                    id="signature_file"
                    type="file"
                    name="signature_file"
                    accept="image/png,image/jpeg"
                    required
                    onChange={(event) => setPreview(event.target.files[0] ? URL.createObjectURL(event.target.files[0]) : null)}
                    className="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700"
                />
                <p className="form-hint">Hasil scan/foto tanda tangan di kertas putih (PNG/JPG, maks. 5 MB). PNG dengan latar transparan paling rapi.</p>
                {errors.signature_file && <p className="form-error">{errors.signature_file}</p>}
            </div>
            <SubmitButton processing={processing}>Simpan tanda tangan</SubmitButton>
        </form>
    );
}

function PasswordTab({ user, personalWords, minLength }) {
    const [values, setValues] = useState({ current: '', password: '', confirmation: '' });
    const [touchedConfirmation, setTouchedConfirmation] = useState(false);
    const { checks, valid, strength } = usePasswordChecks({ ...values, personalWords, minLength });
    const { processing, submit } = useFormSubmit();
    const set = (key) => (event) => setValues((current) => ({ ...current, [key]: event.target.value }));

    const send = (event) => {
        if (!valid) {
            event.preventDefault();
            return;
        }
        submit(event, {
            url: '/profil/password',
            method: 'put',
            onSuccess: () => {
                setValues({ current: '', password: '', confirmation: '' });
                setTouchedConfirmation(false);
            },
        });
    };

    return (
        <form id="ubah-kata-sandi" onSubmit={send} className={cx('card space-y-5 p-6', user.mustChangePassword && 'ring-2 ring-amber-300')}>
            <div>
                <h2 className="text-base font-semibold text-slate-900">Ubah kata sandi</h2>
                <p className="mt-1 text-sm text-slate-500">
                    Pakai kata sandi yang kuat dan tidak dipakai di aplikasi lain.
                    {user.passwordChangedAt && ` Terakhir diubah ${user.passwordChangedAt}.`}
                </p>
            </div>
            <PasswordField name="current_password" label="Kata sandi saat ini" autoComplete="current-password" value={values.current} onChange={set('current')} />
            <PasswordField name="password" label="Kata sandi baru" value={values.password} onChange={set('password')}>
                {strength && (
                    <div className="mt-2">
                        <div className="flex gap-1">
                            {[1, 2, 3].map((level) => (
                                <span key={level} className={cx('h-1.5 flex-1 rounded-full', strength.level >= level ? strength.bar : 'bg-slate-200')} />
                            ))}
                        </div>
                        <p className="mt-1 text-xs">
                            Kekuatan kata sandi: <span className={cx('font-semibold', strength.text)}>{strength.label}</span>
                        </p>
                    </div>
                )}
            </PasswordField>
            <PasswordField name="password_confirmation" label="Ulangi kata sandi baru" value={values.confirmation} onChange={set('confirmation')} onBlur={() => setTouchedConfirmation(true)}>
                {touchedConfirmation && values.confirmation !== '' && values.confirmation !== values.password && <p className="form-error">Konfirmasi kata sandi belum sama dengan kata sandi baru.</p>}
            </PasswordField>
            <ul className="space-y-1 rounded-2xl bg-slate-50 p-3 text-xs">
                {checks.map((check) => (
                    <li key={check.key} className={cx('flex items-center gap-2', check.ok ? 'text-emerald-700' : 'text-slate-500')}>
                        <span className={cx('flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold', check.ok ? 'bg-emerald-100' : 'bg-slate-200')}>{check.ok ? '✓' : '•'}</span>
                        <span>{check.label}</span>
                    </li>
                ))}
            </ul>
            <SubmitButton processing={processing} disabled={!valid}>
                Simpan kata sandi
            </SubmitButton>
        </form>
    );
}

export default function Profile({ tab, user, signatureImage, personalWords, minLength }) {
    return (
        <AppLayout title="Pengaturan" subtitle="Kelola profil dan pengaturan akun Anda">
            {user.mustChangePassword && (
                <div className="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                    <p className="font-semibold">Ganti kata sandi sementara</p>
                    <p className="mt-1">Akun Anda masih memakai kata sandi sementara dari Admin. Ganti kata sandi terlebih dahulu sebelum memakai menu lain.</p>
                    {tab !== 'kata-sandi' && (
                        <Link href="/profil/kata-sandi" className="mt-2 inline-block font-semibold text-brand-700 hover:underline">
                            Ubah kata sandi
                        </Link>
                    )}
                </div>
            )}

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-10">
                {/* Menu pengaturan */}
                <nav className="flex gap-1 overflow-x-auto lg:flex-col" aria-label="Menu pengaturan">
                    {TABS.map((item) => (
                        <Link
                            key={item.key}
                            href={item.href}
                            aria-current={tab === item.key ? 'page' : undefined}
                            className={cx(
                                'flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                tab === item.key ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:bg-white/70 hover:text-slate-900',
                            )}
                        >
                            <Icon d={item.icon} className={cx('h-5 w-5 shrink-0', tab === item.key ? 'text-brand-600' : 'text-slate-400')} />
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="max-w-2xl space-y-6">
                    {tab === 'profil' && <ProfileTab user={user} />}
                    {tab === 'tanda-tangan' && <SignatureTab signatureImage={signatureImage} />}
                    {tab === 'kata-sandi' && <PasswordTab user={user} personalWords={personalWords} minLength={minLength} />}
                </div>
            </div>
        </AppLayout>
    );
}
