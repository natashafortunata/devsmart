import { router } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Kirim <form> biasa lewat Inertia: semua isian (termasuk berkas) dibaca dari elemen form, metode PUT/PATCH/DELETE
 * dikirim sebagai _method seperti form Laravel. Halaman tetap di posisi gulir yang sama dan, bila ada kesalahan
 * validasi, isian dan dialog yang terbuka tidak hilang.
 */
export function useFormSubmit() {
    const [processing, setProcessing] = useState(false);

    const submit = (event, { url, method = 'post', data = {}, onSuccess, onError, preserveScroll = true, only } = {}) => {
        event?.preventDefault();
        if (processing) {
            return;
        }
        const form = event?.currentTarget instanceof HTMLFormElement ? event.currentTarget : null;
        const payload = form ? new FormData(form) : new FormData();
        Object.entries(data).forEach(([key, value]) => {
            if (Array.isArray(value)) {
                value.forEach((item) => payload.append(`${key}[]`, item));
            } else if (value !== undefined && value !== null) {
                payload.set(key, value);
            }
        });
        const verb = method.toLowerCase();
        if (verb !== 'post' && verb !== 'get') {
            payload.set('_method', verb.toUpperCase());
        }

        const options = {
            preserveScroll,
            preserveState: 'errors',
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: (page) => onSuccess?.(page),
            onError: (errors) => onError?.(errors),
        };
        if (only) {
            options.only = only;
        }

        if (verb === 'get') {
            const query = {};
            payload.forEach((value, key) => {
                if (value === '') {
                    return;
                }
                if (key.endsWith('[]')) {
                    query[key.slice(0, -2)] = [...(query[key.slice(0, -2)] ?? []), value];
                } else {
                    query[key] = value;
                }
            });
            router.get(url, query, { ...options, preserveState: true });
            return;
        }
        router.post(url, payload, options);
    };

    return { processing, submit };
}

/** Kirim aksi sederhana (mis. hapus, tandai dibaca) tanpa formulir, dengan konfirmasi opsional. */
export function sendAction(url, { method = 'post', data = {}, confirm: message, preserveScroll = true, onSuccess } = {}) {
    if (message && !window.confirm(message)) {
        return;
    }
    const verb = method.toLowerCase();
    const payload = verb === 'post' ? data : { ...data, _method: verb.toUpperCase() };
    router.post(url, payload, { preserveScroll, onSuccess });
}
