import { Head, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function Login({ maxFailedAttempts }) {
    const { flash } = usePage().props;
    const [showPassword, setShowPassword] = useState(false);
    const [deviceConflict, setDeviceConflict] = useState(Boolean(flash?.deviceConflict));
    const username = useRef(null);
    const form = useForm({ username: '', password: '', remember: false });

    const submit = (event) => {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    };

    const underlineInput =
        'mt-1 block w-full border-0 border-b border-slate-300 bg-transparent py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-0 focus:outline-none';

    return (
        <div className="min-h-screen overflow-x-hidden bg-[#f2f6fd] antialiased">
            <Head title="Masuk" />
            {/* Bentuk latar lembut */}
            <div aria-hidden="true" className="pointer-events-none fixed inset-0 overflow-hidden">
                <div className="absolute -top-40 right-[-10%] h-[34rem] w-[34rem] rounded-full bg-brand-200/50 blur-2xl" />
                <div className="absolute bottom-[-18rem] left-[-12%] h-[36rem] w-[36rem] rounded-full bg-brand-300/40 blur-2xl" />
                <div className="absolute top-1/3 left-[8%] h-24 w-24 rounded-full bg-brand-200/60" />
            </div>

            <main className="relative flex min-h-screen items-center justify-center p-4 sm:p-8">
                <div className="w-full max-w-5xl rounded-[2rem] border-[3px] border-brand-600 bg-white/90 shadow-xl shadow-brand-900/10 backdrop-blur">
                    <div className="grid items-center gap-8 px-6 py-10 sm:px-12 lg:grid-cols-[minmax(0,22rem)_1fr] lg:gap-12 lg:py-14">
                        <div>
                            <p className="text-sm font-bold tracking-[0.25em] text-brand-800">SMART</p>
                            <h1 className="mt-10 text-4xl font-bold text-brand-900 lg:mt-16">Masuk</h1>
                            <p className="mt-2 text-sm text-slate-500">Selamat datang. Masuk dengan akun Anda.</p>

                            {flash?.status && (
                                <div role="status" className="mt-6 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm text-amber-800">
                                    <svg className="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" />
                                        <path strokeLinecap="round" d="M12 7v5l3 2" />
                                    </svg>
                                    <span>{flash.status}</span>
                                </div>
                            )}

                            <form onSubmit={submit} className="mt-8 space-y-6">
                                <div>
                                    <label htmlFor="username" className="text-sm font-medium text-slate-700">
                                        Username
                                    </label>
                                    <input
                                        ref={username}
                                        id="username"
                                        name="username"
                                        value={form.data.username}
                                        onChange={(event) => form.setData('username', event.target.value)}
                                        autoFocus
                                        autoComplete="username"
                                        required
                                        className={`${underlineInput} px-0`}
                                        placeholder="Masukkan username"
                                    />
                                    {form.errors.username && <p className="mt-1 text-xs font-medium text-rose-600">{form.errors.username}</p>}
                                </div>

                                <div>
                                    <label htmlFor="password" className="text-sm font-medium text-slate-700">
                                        Kata sandi
                                    </label>
                                    <div className="relative">
                                        <input
                                            id="password"
                                            name="password"
                                            type={showPassword ? 'text' : 'password'}
                                            value={form.data.password}
                                            onChange={(event) => form.setData('password', event.target.value)}
                                            autoComplete="current-password"
                                            required
                                            className={`${underlineInput} pr-9 pl-0`}
                                            placeholder="Masukkan kata sandi"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPassword(!showPassword)}
                                            className="absolute inset-y-0 right-0 flex items-center text-slate-400 hover:text-brand-600"
                                            aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                                        >
                                            <svg className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24">
                                                {showPassword ? (
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6 0 9.5 6 9.5 6a17 17 0 01-3.2 3.9M6.6 7.6A17 17 0 002.5 12s3.5 6 9.5 6a9.6 9.6 0 004.2-.9M9.9 9.9a3 3 0 004.2 4.2" />
                                                ) : (
                                                    <>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </>
                                                )}
                                            </svg>
                                        </button>
                                    </div>
                                    {form.errors.password ? (
                                        <p className="mt-1 text-xs font-semibold text-rose-600">{form.errors.password}</p>
                                    ) : (
                                        <p className="mt-1 text-xs text-slate-400">Akun dikunci setelah {maxFailedAttempts} kali salah kata sandi.</p>
                                    )}
                                </div>

                                <label className="flex items-center gap-2 text-sm text-slate-500">
                                    <input type="checkbox" name="remember" checked={form.data.remember} onChange={(event) => form.setData('remember', event.target.checked)} className="rounded border-slate-300 text-brand-600" /> Ingat
                                    saya
                                </label>

                                <button
                                    disabled={form.processing}
                                    className="rounded-lg bg-brand-500 px-12 py-3 text-xs font-bold tracking-widest text-white uppercase shadow-lg shadow-brand-500/30 transition hover:bg-brand-600 focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:outline-none disabled:opacity-70"
                                >
                                    {form.processing ? 'Memproses…' : 'Masuk'}
                                </button>
                            </form>
                        </div>

                        <div className="hidden lg:block" aria-hidden="true">
                            <Illustration />
                        </div>
                    </div>
                </div>
            </main>

            {deviceConflict && (
                <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 sm:items-center sm:p-4" onKeyDown={(event) => event.key === 'Escape' && setDeviceConflict(false)}>
                    <div role="alertdialog" aria-modal="true" aria-labelledby="device-conflict-title" aria-describedby="device-conflict-body" className="w-full max-w-md rounded-t-2xl bg-white p-6 shadow-xl sm:rounded-2xl">
                        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                            <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="2.5" y="4" width="12" height="9" rx="1.5" />
                                <path strokeLinecap="round" d="M6 16h5M8.5 13v3" />
                                <rect x="16" y="8" width="5.5" height="11" rx="1.2" />
                                <path strokeLinecap="round" d="M18.2 16.8h1" />
                            </svg>
                        </div>
                        <h2 id="device-conflict-title" className="mt-4 text-lg font-bold text-brand-900">
                            Tidak dapat mengakses di 2 perangkat
                        </h2>
                        <p id="device-conflict-body" className="mt-2 text-sm leading-relaxed text-slate-600">
                            {flash.deviceConflict}
                        </p>
                        <p className="mt-2 text-sm leading-relaxed text-slate-600">Bila ingin melanjutkan di perangkat ini, masuk kembali. Perangkat lain akan dikeluarkan.</p>
                        <p className="mt-2 text-xs text-slate-500">Bukan Anda yang masuk di perangkat lain? Segera ganti kata sandi atau hubungi Admin.</p>
                        <button
                            type="button"
                            autoFocus
                            onClick={() => {
                                setDeviceConflict(false);
                                setTimeout(() => username.current?.focus(), 0);
                            }}
                            className="mt-6 w-full rounded-xl bg-brand-700 px-4 py-3 text-sm font-semibold text-white hover:bg-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                        >
                            Mengerti
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}

/** Ilustrasi SMART: Management (pengaturan), Approval (dokumen bertanda tangan), Records (arsip), Tracking (alur persetujuan). */
function Illustration() {
    const label = (x, y, first, rest) => (
        <text x={x} y={y} textAnchor="middle" fontSize="13" fontWeight="700" fill="#1b4072">
            <tspan fill="#b08934">{first}</tspan>
            {rest}
        </text>
    );
    return (
        <svg viewBox="0 0 560 420" className="w-full" fill="none" xmlns="http://www.w3.org/2000/svg" style={{ fontFamily: 'inherit' }}>
            <path d="M118 262c-16-74 30-150 104-170 56-15 98 12 152-4 64-19 116 6 134 62 22 68-8 134-74 152-62 17-120-4-180 6-68 12-122-4-136-46z" fill="#adc8e8" opacity=".45" />
            <circle cx="520" cy="190" r="10" fill="#adc8e8" />
            <circle cx="30" cy="180" r="7" fill="#adc8e8" />
            <ellipse cx="296" cy="322" rx="178" ry="16" fill="#d6e4f4" opacity=".8" />
            <path d="M150 320h292" stroke="#7ca6d8" strokeWidth="2" />

            <rect x="160" y="84" width="272" height="184" rx="14" fill="#eef4fb" stroke="#4c82c4" strokeWidth="3" />
            <rect x="180" y="102" width="92" height="8" rx="4" fill="#7ca6d8" />
            <rect x="180" y="116" width="58" height="6" rx="3" fill="#adc8e8" />
            <circle cx="398" cy="106" r="4" fill="#adc8e8" />
            <circle cx="410" cy="106" r="4" fill="#adc8e8" />
            <path d="M204 156h188" stroke="#adc8e8" strokeWidth="5" strokeLinecap="round" />
            <path d="M204 156h124" stroke="#2d66ab" strokeWidth="5" strokeLinecap="round" />
            {[204, 266, 328].map((x) => (
                <g key={x}>
                    <circle cx={x} cy="156" r="14" fill="#2d66ab" />
                    <path d={`M${x - 6} 156l4 4 8-8`} stroke="#fff" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
                    <rect x={x - 18} y="180" width="36" height="6" rx="3" fill="#adc8e8" />
                </g>
            ))}
            <circle cx="390" cy="156" r="14" fill="#fff" stroke="#7ca6d8" strokeWidth="3" />
            <circle cx="390" cy="156" r="5" fill="#7ca6d8" />
            <rect x="372" y="180" width="36" height="6" rx="3" fill="#d6e4f4" />
            <rect x="182" y="206" width="228" height="44" rx="8" fill="#d6e4f4" />
            <rect x="194" y="214" width="22" height="28" rx="3" fill="#fff" stroke="#4c82c4" strokeWidth="2" />
            <path d="M199 223h12M199 229h12M199 235h8" stroke="#adc8e8" strokeWidth="2" strokeLinecap="round" />
            <rect x="226" y="217" width="110" height="7" rx="3.5" fill="#7ca6d8" />
            <rect x="226" y="231" width="76" height="6" rx="3" fill="#adc8e8" />
            <rect x="350" y="220" width="48" height="16" rx="8" fill="#2d66ab" />
            <rect x="283" y="268" width="26" height="40" fill="#7ca6d8" />
            <rect x="250" y="306" width="92" height="10" rx="5" fill="#4c82c4" />
            <path d="M470 118c-6 22-30 36-62 38" stroke="#2d66ab" strokeWidth="2.5" strokeDasharray="5 6" strokeLinecap="round" />
            <path d="M478 62c-13 0-23 10-23 23 0 17 23 37 23 37s23-20 23-37c0-13-10-23-23-23z" fill="#2d66ab" />
            <circle cx="478" cy="85" r="8" fill="#fff" />
            {label(478, 50, 'T', 'racking')}

            <rect x="34" y="58" width="108" height="76" rx="12" fill="#fff" stroke="#4c82c4" strokeWidth="2.5" />
            <circle cx="66" cy="96" r="15" stroke="#4c82c4" strokeWidth="7" strokeDasharray="4.6 3.3" />
            <circle cx="66" cy="96" r="10" fill="#4c82c4" />
            <circle cx="66" cy="96" r="4" fill="#fff" />
            <path d="M94 80h36M94 96h36M94 112h36" stroke="#adc8e8" strokeWidth="4" strokeLinecap="round" />
            <circle cx="118" cy="80" r="5" fill="#2d66ab" />
            <circle cx="104" cy="96" r="5" fill="#2d66ab" />
            <circle cx="124" cy="112" r="5" fill="#2d66ab" />
            {label(88, 154, 'M', 'anagement')}

            <rect x="40" y="196" width="96" height="112" rx="8" fill="#fff" stroke="#4c82c4" strokeWidth="2.5" />
            <path d="M54 214h52M54 226h68M54 238h44" stroke="#adc8e8" strokeWidth="4" strokeLinecap="round" />
            <path d="M54 274c8-14 14-14 16-4s8 10 14-4 10-10 12 2" stroke="#2d66ab" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
            <path d="M54 286h44" stroke="#7ca6d8" strokeWidth="2" strokeLinecap="round" />
            <circle cx="122" cy="292" r="19" fill="#2d66ab" stroke="#fff" strokeWidth="3" />
            <path d="M113 292l6 6 12-12" stroke="#fff" strokeWidth="3.5" strokeLinecap="round" strokeLinejoin="round" />
            {label(88, 336, 'A', 'pproval')}

            <path d="M456 226h28l8 10h44a6 6 0 016 6v58a6 6 0 01-6 6h-80a6 6 0 01-6-6v-68a6 6 0 016-6z" fill="#7ca6d8" />
            <rect x="464" y="234" width="64" height="44" rx="3" fill="#fff" stroke="#adc8e8" strokeWidth="2" />
            <path d="M472 244h40M472 252h48M472 260h30" stroke="#adc8e8" strokeWidth="3" strokeLinecap="round" />
            <path d="M450 258h92a6 6 0 016 7l-6 35a6 6 0 01-6 5h-80a6 6 0 01-6-6z" fill="#4c82c4" />
            <rect x="474" y="272" width="44" height="14" rx="7" fill="#fff" opacity=".9" />
            <path d="M484 279h24" stroke="#4c82c4" strokeWidth="3" strokeLinecap="round" />
            {label(496, 330, 'R', 'ecords')}
        </svg>
    );
}
