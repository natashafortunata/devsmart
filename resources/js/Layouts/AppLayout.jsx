import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import IdleTimeout from '../Components/IdleTimeout';
import { Icon } from '../Components/ui';
import { cx } from '../lib/format';

/**
 * Tata letak halaman setelah login: menu samping, header (judul, jam sistem, mode gelap, notifikasi, akun),
 * pesan berhasil, daftar kesalahan validasi, dan batas waktu sesi idle.
 */
export default function AppLayout({ title, subtitle, children }) {
    const { auth, nav, flash, errors } = usePage().props;
    const [sidebar, setSidebar] = useState(false);

    // Tutup menu samping ponsel setiap kali berpindah halaman.
    useEffect(() => router.on('navigate', () => setSidebar(false)), []);

    const errorList = Object.values(errors ?? {});

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen lg:flex">
                {sidebar && <div className="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" onClick={() => setSidebar(false)} />}
                <aside className={cx('fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-brand-800 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0', sidebar ? 'translate-x-0' : '-translate-x-full')}>
                    <Link href="/" className="flex items-center gap-3 px-5 py-5">
                        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-sm font-bold text-white shadow">SM</span>
                        <span>
                            <span className="block text-lg font-bold tracking-wide text-white">SMART</span>
                            <span className="block text-[11px] leading-tight text-brand-200">Management · Approval · Records · Tracking</span>
                        </span>
                    </Link>
                    <nav className="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-3 pb-6">
                        {nav?.menu.map((item) => (
                            <Link key={item.label} href={item.href} className={cx('nav-link', item.active && 'nav-link-active')}>
                                <Icon d={item.icon} className="h-5 w-5 shrink-0" />
                                <span className="flex-1">{item.label}</span>
                                {item.badge > 0 && <span className="rounded-full bg-gold-500 px-2 py-0.5 text-xs font-bold text-white">{item.badge}</span>}
                            </Link>
                        ))}
                        {nav?.groups.map((group) => (
                            <div key={group.label}>
                                <p className="px-3 pt-6 pb-2 text-[11px] font-semibold tracking-widest text-brand-300 uppercase">{group.label}</p>
                                {group.items.map((item) => (
                                    <Link key={item.label} href={item.href} className={cx('nav-link py-1.5', item.active && 'nav-link-active')}>
                                        <span className={cx('h-1.5 w-1.5 rounded-full', item.active ? 'bg-gold-500' : 'bg-brand-400')} />
                                        {item.label}
                                    </Link>
                                ))}
                            </div>
                        ))}
                    </nav>
                    <div className="border-t border-white/10 px-5 py-4 text-xs text-brand-200">{auth?.scope}</div>
                </aside>

                <div className="flex min-w-0 flex-1 flex-col">
                    <header className="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur sm:px-6">
                        <button className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" onClick={() => setSidebar(true)} aria-label="Buka menu">
                            <Icon d="M4 6h16M4 12h16M4 18h16" className="h-6 w-6" strokeWidth={2} />
                        </button>
                        <div className="min-w-0 flex-1">
                            <h1 className="truncate text-lg font-semibold text-slate-900">{title}</h1>
                            {subtitle && <p className="truncate text-xs text-slate-500">{subtitle}</p>}
                        </div>
                        <SystemClock />
                        <ThemeToggle />
                        <NotificationMenu />
                        <AccountMenu />
                    </header>

                    <main className="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                        <FlashSuccess message={flash?.success} />
                        {errorList.length > 0 && (
                            <div className="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                <p className="font-semibold">Ada yang perlu diperbaiki:</p>
                                <ul className="mt-1 list-disc space-y-0.5 pl-5">
                                    {errorList.map((error, index) => (
                                        <li key={index}>{error}</li>
                                    ))}
                                </ul>
                            </div>
                        )}
                        {children}
                    </main>
                </div>
            </div>
            <IdleTimeout />
        </>
    );
}

/** Pesan berhasil, hilang sendiri setelah 6 detik. */
function FlashSuccess({ message }) {
    const [visible, setVisible] = useState(Boolean(message));

    useEffect(() => {
        setVisible(Boolean(message));
        if (!message) {
            return undefined;
        }
        const timer = setTimeout(() => setVisible(false), 6000);
        return () => clearTimeout(timer);
    }, [message]);

    if (!visible) {
        return null;
    }
    return (
        <div className="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <Icon d="M5 13l4 4L19 7" className="mt-0.5 h-5 w-5 shrink-0" strokeWidth={2} />
            <span className="flex-1">{message}</span>
            <button onClick={() => setVisible(false)} className="text-emerald-600" aria-label="Tutup">
                &times;
            </button>
        </div>
    );
}

/** Hari, tanggal, dan jam sistem: mengikuti jam server (bukan jam perangkat) dan zona waktu aplikasi. */
function SystemClock() {
    const { clock } = usePage().props;
    const offset = useRef(new Date(clock.now).getTime() - Date.now());
    const [now, setNow] = useState(() => new Date(Date.now() + offset.current));

    useEffect(() => {
        offset.current = new Date(clock.now).getTime() - Date.now();
    }, [clock.now]);

    useEffect(() => {
        const timer = setInterval(() => setNow(new Date(Date.now() + offset.current)), 1000);
        return () => clearInterval(timer);
    }, []);

    const date = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric', timeZone: clock.timezone }).format(now);
    const time = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: clock.timezone }).format(now).replace(/:/g, '.');

    return (
        <div className="hidden shrink-0 items-center gap-2 rounded-xl bg-slate-50 px-3 py-1.5 sm:flex" title="Tanggal dan jam sistem">
            <Icon className="h-5 w-5 text-brand-600">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path strokeLinecap="round" d="M16 3v4M8 3v4M3 10h18" />
            </Icon>
            <div className="text-right leading-tight">
                <p className="text-xs font-semibold text-slate-800">{date}</p>
                <p className="text-[11px] text-slate-500">
                    <span>{time}</span> {clock.abbreviation}
                </p>
            </div>
        </div>
    );
}

/** Mode terang / gelap; pilihan disimpan di perangkat pengguna. */
function ThemeToggle() {
    const [dark, setDark] = useState(() => document.documentElement.classList.contains('dark'));
    const toggle = () => {
        const next = !dark;
        setDark(next);
        document.documentElement.classList.toggle('dark', next);
        try {
            localStorage.setItem('smart-theme', next ? 'dark' : 'light');
        } catch {
            // Penyimpanan diblokir: mode tetap berlaku sampai halaman dimuat ulang.
        }
    };
    const label = dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap';

    return (
        <button type="button" onClick={toggle} className="rounded-xl p-2 text-slate-600 hover:bg-slate-100" title={label} aria-label={label}>
            {dark ? (
                <Icon className="h-6 w-6">
                    <circle cx="12" cy="12" r="4" />
                    <path strokeLinecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4l1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                </Icon>
            ) : (
                <Icon d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z" className="h-6 w-6" />
            )}
        </button>
    );
}

/** Menu tarik-turun yang tertutup saat klik di luar. */
function useDropdown() {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);
    useEffect(() => {
        if (!open) {
            return undefined;
        }
        const onClick = (event) => {
            if (ref.current && !ref.current.contains(event.target)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', onClick);
        return () => document.removeEventListener('mousedown', onClick);
    }, [open]);
    useEffect(() => router.on('navigate', () => setOpen(false)), []);
    return { open, setOpen, ref };
}

function NotificationMenu() {
    const { notifications } = usePage().props;
    const { open, setOpen, ref } = useDropdown();
    const count = notifications?.unreadCount ?? 0;

    return (
        <div className="relative" ref={ref}>
            <button className="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100" onClick={() => setOpen(!open)} aria-label="Notifikasi">
                <Icon d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-4-5.7V5a2 2 0 10-4 0v.3A6 6 0 006 11v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" className="h-6 w-6" />
                {count > 0 && <span className="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{count > 9 ? '9+' : count}</span>}
            </button>
            {open && (
                <div className="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:w-96">
                    <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p className="text-sm font-semibold">Notifikasi</p>
                        {count > 0 && (
                            <button className="text-xs font-medium text-brand-600 hover:underline" onClick={() => router.post('/notifikasi/baca-semua', {}, { preserveScroll: true })}>
                                Tandai semua dibaca
                            </button>
                        )}
                    </div>
                    <div className="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        {notifications.items.length === 0 && <p className="px-4 py-8 text-center text-sm text-slate-500">Tidak ada notifikasi baru.</p>}
                        {notifications.items.map((notification) => (
                            <Link key={notification.id} href={notification.url} className="block px-4 py-3 hover:bg-slate-50">
                                <p className="text-sm font-semibold text-slate-800">{notification.title}</p>
                                <p className="mt-0.5 text-xs text-slate-600">{notification.message}</p>
                                <p className="mt-1 text-[11px] text-slate-400">{notification.time}</p>
                            </Link>
                        ))}
                    </div>
                    <Link href="/notifikasi" className="block border-t border-slate-100 px-4 py-2.5 text-center text-xs font-semibold text-brand-600 hover:bg-slate-50">
                        Lihat semua notifikasi
                    </Link>
                </div>
            )}
        </div>
    );
}

function AccountMenu() {
    const { auth } = usePage().props;
    const { open, setOpen, ref } = useDropdown();

    return (
        <div className="relative" ref={ref}>
            <button className="flex items-center gap-2 rounded-xl p-1.5 hover:bg-slate-100" onClick={() => setOpen(!open)}>
                <span className="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">{auth?.user.initials}</span>
                <span className="hidden text-left sm:block">
                    <span className="block text-sm font-semibold text-slate-800">{auth?.user.name}</span>
                    <span className="block text-xs text-slate-500">{auth?.user.position}</span>
                </span>
            </button>
            {open && (
                <div className="absolute right-0 mt-2 w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 shadow-xl">
                    <Link href="/profil" className="block px-4 py-2 text-sm hover:bg-slate-50">
                        Pengaturan
                    </Link>
                    <button className="block w-full px-4 py-2 text-left text-sm text-rose-600 hover:bg-slate-50" onClick={() => router.post('/logout')}>
                        Keluar
                    </button>
                </div>
            )}
        </div>
    );
}
