import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { csrfHeaders } from '../lib/format';

const ACTIVITY_KEY = 'smart-last-activity';
const ACTIVITY_EVENTS = ['mousemove', 'mousedown', 'pointerdown', 'keydown', 'wheel', 'scroll', 'touchstart'];

/**
 * Batas waktu sesi idle (Pengaturan Sistem): peringatan hitung mundur, lalu keluar otomatis ke halaman login.
 * Aktivitas dibagikan antar-tab lewat localStorage agar tab yang tidak dipakai tidak mengeluarkan tab yang aktif.
 * Selama pengguna aktif, heartbeat memberi tahu server agar pemeriksaan cadangan di server tidak menganggapnya idle.
 * Satu akun satu perangkat: pemeriksaan berkala mengeluarkan perangkat ini bila akun masuk di perangkat lain.
 */
export default function IdleTimeout() {
    const { idle } = usePage().props;
    const [warning, setWarning] = useState(false);
    const [remaining, setRemaining] = useState(0);
    const state = useRef({ lastActivity: Date.now(), lastHeartbeat: Date.now(), lastEvent: 0, expired: false });
    const config = useRef(idle);
    config.current = idle;

    const share = (timestamp) => {
        try {
            localStorage.setItem(ACTIVITY_KEY, String(timestamp));
        } catch {
            // localStorage tidak tersedia (mode privat tertentu): cukup hitung per tab.
        }
    };

    const sharedLastActivity = () => {
        let shared = 0;
        try {
            shared = Number(localStorage.getItem(ACTIVITY_KEY)) || 0;
        } catch {
            shared = 0;
        }
        return Math.max(state.current.lastActivity, shared);
    };

    const leave = (url) => {
        state.current.expired = true;
        setWarning(false);
        window.location.href = url;
    };

    const expire = useCallback(() => leave(config.current.expiredUrl), []);

    /** 401 karena akun masuk di perangkat lain: halaman login menampilkan popupnya. */
    const leaveIfReplaced = async (response) => {
        const data = await response.json().catch(() => ({}));
        if (data.reason !== 'other_device' || !data.redirect) {
            return false;
        }
        leave(data.redirect);
        return true;
    };

    const heartbeat = useCallback(async () => {
        state.current.lastHeartbeat = Date.now();
        try {
            const response = await fetch(config.current.heartbeatUrl, {
                method: 'POST',
                headers: { ...csrfHeaders(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.status === 401 || response.status === 419) {
                if (!(await leaveIfReplaced(response))) {
                    expire();
                }
            }
        } catch {
            // Koneksi terputus sesaat: coba lagi pada aktivitas berikutnya.
            state.current.lastHeartbeat = 0;
        }
    }, [expire]);

    const check = useCallback(() => {
        if (state.current.expired) {
            return;
        }
        const timeoutSeconds = config.current.timeoutSeconds;
        const remainingMs = timeoutSeconds * 1000 - (Date.now() - sharedLastActivity());
        if (remainingMs <= 0) {
            expire();
            return;
        }
        const seconds = Math.ceil(remainingMs / 1000);
        setRemaining(seconds);
        setWarning(seconds <= Math.min(60, Math.floor(timeoutSeconds / 2)));
    }, [expire]);

    const checkDevice = useCallback(async () => {
        if (state.current.expired || document.visibilityState === 'hidden') {
            return;
        }
        try {
            const response = await fetch(config.current.deviceUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.status === 401) {
                await leaveIfReplaced(response);
            }
        } catch {
            // Koneksi terputus sesaat: coba lagi pada pemeriksaan berikutnya.
        }
    }, []);

    const activity = useCallback(() => {
        if (state.current.expired) {
            return;
        }
        state.current.lastActivity = Date.now();
        share(state.current.lastActivity);
        setWarning(false);
        if (state.current.lastActivity - state.current.lastHeartbeat >= config.current.heartbeatSeconds * 1000) {
            heartbeat();
        }
    }, [heartbeat]);

    useEffect(() => {
        if (!idle) {
            return undefined;
        }
        share(state.current.lastActivity);

        const onActivity = () => {
            const now = Date.now();
            // Gerakan mouse terjadi puluhan kali per detik; cukup diproses sekali per detik.
            if (now - state.current.lastEvent >= 1000) {
                state.current.lastEvent = now;
                activity();
            }
        };
        const onStorage = (event) => event.key === ACTIVITY_KEY && check();
        const onVisibility = () => {
            check();
            checkDevice();
        };

        ACTIVITY_EVENTS.forEach((type) => document.addEventListener(type, onActivity, { capture: true, passive: true }));
        window.addEventListener('storage', onStorage);
        document.addEventListener('visibilitychange', onVisibility);
        const timer = setInterval(check, 1000);
        const deviceTimer = setInterval(checkDevice, idle.deviceCheckSeconds * 1000);
        // Berpindah halaman lewat Inertia juga aktivitas (server sudah mencatatnya).
        const offNavigate = router.on('navigate', () => {
            state.current.lastHeartbeat = Date.now();
            activity();
        });

        return () => {
            ACTIVITY_EVENTS.forEach((type) => document.removeEventListener(type, onActivity, { capture: true }));
            window.removeEventListener('storage', onStorage);
            document.removeEventListener('visibilitychange', onVisibility);
            clearInterval(timer);
            clearInterval(deviceTimer);
            offNavigate();
        };
    }, [Boolean(idle)]); // eslint-disable-line react-hooks/exhaustive-deps

    if (!idle || !warning) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4" role="alertdialog" aria-modal="true" aria-labelledby="idle-warning-title" aria-describedby="idle-warning-text" data-idle-timeout>
            <div className="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
                <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                    <svg className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path strokeLinecap="round" d="M12 7v5l3 2" />
                    </svg>
                </span>
                <h2 id="idle-warning-title" className="mt-4 text-lg font-semibold text-slate-900">
                    Sesi akan berakhir
                </h2>
                <p id="idle-warning-text" className="mt-1 text-sm text-slate-600">
                    Tidak ada aktivitas selama hampir {idle.timeoutMinutes} menit. Anda akan keluar otomatis dalam <span className="font-bold text-slate-900 tabular-nums">{remaining}</span> detik.
                </p>
                <div className="mt-5 flex justify-center gap-2">
                    <button className="btn btn-secondary btn-sm" onClick={() => router.post('/logout')}>
                        Keluar sekarang
                    </button>
                    <button
                        type="button"
                        className="btn btn-primary btn-sm"
                        onClick={() => {
                            activity();
                            heartbeat();
                        }}
                    >
                        Tetap masuk
                    </button>
                </div>
            </div>
        </div>
    );
}
