import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { cx, digitsOnly, formatNumber } from '../lib/format';

/** Ikon garis sederhana dari path SVG. */
export function Icon({ d, className = 'h-5 w-5', strokeWidth = 1.8, children }) {
    return (
        <svg className={className} fill="none" stroke="currentColor" strokeWidth={strokeWidth} viewBox="0 0 24 24" aria-hidden="true">
            {d ? <path strokeLinecap="round" strokeLinejoin="round" d={d} /> : children}
        </svg>
    );
}

/** Lencana status pengajuan; `status` = { label, classes } dari server. */
export function StatusBadge({ status, className = '' }) {
    if (!status) {
        return null;
    }
    return (
        <span className={cx('badge', status.classes, className)}>
            <span className="h-1.5 w-1.5 rounded-full bg-current" />
            {status.label}
        </span>
    );
}

/** Logo perusahaan; tanpa logo tampil lingkaran berwarna dengan kode perusahaan. */
export function CompanyLogo({ company, className = 'h-10 w-10' }) {
    if (!company) {
        return null;
    }
    if (company.logoUrl) {
        return <img src={company.logoUrl} alt={`Logo ${company.code}`} className={cx('keep-white shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1', className)} />;
    }
    return (
        <span className={cx('flex shrink-0 items-center justify-center rounded-full text-xs font-bold text-white', className)} style={{ background: company.logoColor }}>
            {company.code}
        </span>
    );
}

/** Pemberitahuan mode lihat saja untuk peran tanpa akses ubah. */
export function ReadOnlyNotice({ show }) {
    if (!show) {
        return null;
    }
    return (
        <div className="mb-4 flex items-center gap-2 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm text-brand-800">
            <Icon className="h-4 w-4 shrink-0" strokeWidth={2}>
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                <circle cx="12" cy="12" r="3" />
            </Icon>
            Mode lihat saja. Perubahan data dilakukan oleh peran yang memiliki akses ubah.
        </div>
    );
}

/** Pesan kesalahan validasi untuk satu isian. */
export function FieldError({ name, message }) {
    const { errors } = usePage().props;
    const text = message ?? errors?.[name];
    return text ? <p className="form-error">{text}</p> : null;
}

/** Tombol kirim yang berubah menjadi "Memproses…" agar tidak ditekan dua kali. */
export function SubmitButton({ processing, children, className = 'btn btn-primary', disabled, ...props }) {
    return (
        <button type="submit" className={className} disabled={processing || disabled} {...props}>
            {processing ? (
                <>
                    <span className="spinner spinner-sm" /> Memproses…
                </>
            ) : (
                children
            )}
        </button>
    );
}

/**
 * Input rupiah: tampil dengan pemisah ribuan (41.160.000), dikirim sebagai angka murni (41160000) lewat
 * input tersembunyi `name`. Bisa dikendalikan (value + onChange) atau berdiri sendiri (defaultValue).
 */
export function RupiahInput({ name, id, value, defaultValue, onChange, required, className = '', ...props }) {
    const initial = defaultValue === null || defaultValue === undefined || defaultValue === '' ? '' : String(Math.round(Number(defaultValue)));
    const [ownValue, setOwnValue] = useState(initial);
    const raw = value !== undefined ? String(value ?? '') : ownValue;

    const update = (event) => {
        const input = event.target;
        const digitsBeforeCaret = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D/g, '').length;
        const next = digitsOnly(input.value);
        if (value === undefined) {
            setOwnValue(next);
        }
        onChange?.(next);

        // Kursor tetap setelah digit yang sama walaupun titik ribuan bertambah atau berkurang.
        requestAnimationFrame(() => {
            let position = 0;
            for (let seen = 0; position < input.value.length && seen < digitsBeforeCaret; position++) {
                if (/\d/.test(input.value[position])) {
                    seen++;
                }
            }
            input.setSelectionRange(position, position);
        });
    };

    return (
        <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-500">Rp</span>
            <input type="text" inputMode="numeric" autoComplete="off" id={id ?? name} value={formatNumber(raw)} onChange={update} className={cx('form-input pl-10', className)} required={required} {...props} />
            {name && <input type="hidden" name={name} value={raw} />}
        </div>
    );
}

/** Isian kata sandi dengan tombol tampil/sembunyikan. */
export function PasswordField({ name, label, value, onChange, autoComplete = 'new-password', children, required = true, ...props }) {
    const [visible, setVisible] = useState(false);
    return (
        <div>
            {label && (
                <label className="form-label" htmlFor={name}>
                    {label}
                </label>
            )}
            <div className="relative">
                <input id={name} name={name} type={visible ? 'text' : 'password'} value={value} onChange={onChange} autoComplete={autoComplete} required={required} className="form-input pr-11" {...props} />
                <button
                    type="button"
                    onClick={() => setVisible(!visible)}
                    className="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-brand-600"
                    aria-label={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                    title={visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                >
                    {visible ? (
                        <Icon d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6 0 9.5 6 9.5 6a17 17 0 01-3.2 3.9M6.6 7.6A17 17 0 002.5 12s3.5 6 9.5 6a9.6 9.6 0 004.2-.9M9.9 9.9a3 3 0 004.2 4.2" />
                    ) : (
                        <Icon>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </Icon>
                    )}
                </button>
            </div>
            <FieldError name={name} />
            {children}
        </div>
    );
}

/**
 * Navigasi halaman (paginator Laravel). `paginator` = { links, from, to, total } hasil toArray().
 */
export function Pagination({ paginator }) {
    if (!paginator || !paginator.links || paginator.last_page <= 1) {
        return null;
    }
    const label = (text) => text.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Sebelumnya/i, '').replace(/Next|Berikutnya/i, '').trim() || text;
    return (
        <nav className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm" aria-label="Navigasi halaman">
            <p className="text-slate-500">
                Menampilkan {paginator.from}–{paginator.to} dari {paginator.total}
            </p>
            <div className="flex flex-wrap gap-1">
                {paginator.links.map((link, index) =>
                    link.url ? (
                        <Link
                            key={index}
                            href={link.url}
                            preserveScroll={false}
                            className={cx('min-w-9 rounded-lg px-3 py-1.5 text-center', link.active ? 'bg-brand-700 font-semibold text-white' : 'text-slate-600 hover:bg-slate-100')}
                        >
                            {label(link.label)}
                        </Link>
                    ) : (
                        <span key={index} className="min-w-9 rounded-lg px-3 py-1.5 text-center text-slate-300">
                            {label(link.label)}
                        </span>
                    ),
                )}
            </div>
        </nav>
    );
}

/** Kotak kosong untuk daftar tanpa data. */
export function EmptyState({ children }) {
    return <p className="px-5 py-10 text-center text-sm text-slate-500">{children}</p>;
}
