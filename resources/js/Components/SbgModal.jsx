import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { useFormSubmit } from '../lib/forms';
import Modal, { ModalFooter } from './Modal';
import { SubmitButton } from './ui';

const OPEN_EVENT = 'open-sbg';

/** Buka popup Isi Nomor SBG; `data` = { action, number, current, detail } dari server. */
export const openSbg = (data) => window.dispatchEvent(new CustomEvent(OPEN_EVENT, { detail: data }));

/** Tombol pembuka popup Nomor SBG untuk satu pengajuan. */
export function SbgTrigger({ sbg, className = 'text-left', children }) {
    return (
        <button type="button" className={className} onClick={() => openSbg(sbg)}>
            {children}
        </button>
    );
}

/**
 * Popup pengisian Nomor SBG. Cukup satu per halaman; dibuka oleh SbgTrigger. Bila validasi gagal, popup tetap
 * terbuka untuk pengajuan yang sama beserta pesan kesalahannya.
 */
export default function SbgModal() {
    const { errors } = usePage().props;
    const [data, setData] = useState(null);
    const [value, setValue] = useState('');
    const input = useRef(null);
    const { processing, submit } = useFormSubmit();

    useEffect(() => {
        const onOpen = (event) => {
            setData(event.detail);
            setValue(event.detail.current ?? '');
            setTimeout(() => input.current?.focus(), 0);
        };
        window.addEventListener(OPEN_EVENT, onOpen);
        return () => window.removeEventListener(OPEN_EVENT, onOpen);
    }, []);

    const close = () => setData(null);

    return (
        <Modal open={data !== null} onClose={close} maxWidth="sm:max-w-md" labelledBy="sbg-modal-title">
            {data && (
                <form onSubmit={(event) => submit(event, { url: data.action, method: 'put', onSuccess: close })}>
                    <div className="border-b border-slate-100 px-6 py-4">
                        <h3 id="sbg-modal-title" className="text-lg font-semibold text-slate-900">
                            Isi Nomor SBG
                        </h3>
                        <p className="mt-1 text-sm text-slate-500">
                            Pengajuan <span className="font-semibold text-slate-700">{data.number}</span>. Isi setelah transaksi diinput ke core system.
                        </p>
                    </div>
                    <div className="px-6 py-5">
                        <label htmlFor="sbg-modal-input" className="form-label">
                            Nomor SBG
                        </label>
                        <input
                            id="sbg-modal-input"
                            ref={input}
                            name="sbg_number"
                            value={value}
                            onChange={(event) => setValue(event.target.value)}
                            maxLength={100}
                            required
                            placeholder="Masukkan nomor SBG"
                            autoComplete="off"
                            className="form-input font-mono"
                        />
                        {errors?.sbg_number && <p className="mt-1 text-xs font-medium text-rose-600">{errors.sbg_number}</p>}
                        {data.detail && (
                            <Link href={data.detail} className="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline" onClick={close}>
                                Lihat detail pengajuan →
                            </Link>
                        )}
                    </div>
                    <ModalFooter>
                        <button type="button" className="btn btn-secondary" onClick={close}>
                            Batal
                        </button>
                        <SubmitButton processing={processing}>Simpan</SubmitButton>
                    </ModalFooter>
                </form>
            )}
        </Modal>
    );
}
