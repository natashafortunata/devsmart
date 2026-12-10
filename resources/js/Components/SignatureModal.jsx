import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import SignaturePad from 'signature_pad';
import { useFormSubmit } from '../lib/forms';
import { cx } from '../lib/format';
import Modal, { ModalFooter, ModalHeader } from './Modal';
import { SubmitButton } from './ui';

/**
 * Dialog tanda tangan: memakai tanda tangan tersimpan di profil lalu dikonfirmasi kata sandi. Menggambar di layar
 * hanya tersedia untuk pengaju (allowDraw). `signature` = { stored, missingMessage, editUrl } dari server.
 */
export default function SignatureModal({ action, title, button, buttonClass = 'btn btn-primary', description, allowDraw = false, signature, children }) {
    const { errors } = usePage().props;
    const stored = signature?.stored ?? null;
    const canSign = allowDraw || stored !== null;
    const [open, setOpen] = useState(false);
    const [mode, setMode] = useState(stored !== null ? 'stored' : 'draw');
    const [empty, setEmpty] = useState(true);
    const canvas = useRef(null);
    const pad = useRef(null);
    const { processing, submit } = useFormSubmit();

    useEffect(() => {
        if (!open || mode !== 'draw' || !canvas.current) {
            return undefined;
        }
        const element = canvas.current;
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        element.width = element.offsetWidth * ratio;
        element.height = element.offsetHeight * ratio;
        element.getContext('2d').scale(ratio, ratio);
        const instance = new SignaturePad(element, { penColor: '#1b2d78', backgroundColor: 'rgba(0,0,0,0)' });
        instance.addEventListener('endStroke', () => setEmpty(instance.isEmpty()));
        pad.current = instance;
        setEmpty(true);
        return () => {
            instance.off();
            pad.current = null;
        };
    }, [open, mode]);

    const send = (event) => {
        event.preventDefault();
        let signatureData = '';
        if (mode === 'draw') {
            if (!pad.current || pad.current.isEmpty()) {
                window.alert('Tanda tangan masih kosong. Gambar tanda tangan terlebih dahulu.');
                return;
            }
            signatureData = pad.current.toDataURL('image/png');
        }
        submit(event, { url: action, data: { signature_source: mode, signature_data: signatureData }, onSuccess: () => setOpen(false) });
    };

    return (
        <>
            <button type="button" className={buttonClass} onClick={() => setOpen(true)}>
                {button}
            </button>
            <Modal open={open} onClose={() => setOpen(false)} labelledBy="signature-modal-title">
                <form onSubmit={send}>
                    <ModalHeader id="signature-modal-title" title={title} description={description} />
                    <div className="space-y-5 px-6 py-5">
                        {children}

                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <span className="form-label mb-0">Tanda tangan</span>
                                {allowDraw && stored && (
                                    <div className="flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                                        {[
                                            ['stored', 'Tersimpan'],
                                            ['draw', 'Gambar'],
                                        ].map(([value, label]) => (
                                            <button key={value} type="button" onClick={() => setMode(value)} className={cx('rounded-lg px-3 py-1', mode === value ? 'bg-white text-brand-700 shadow' : 'text-slate-500')}>
                                                {label}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                            {stored && mode === 'stored' && (
                                <div>
                                    <div className="keep-white flex h-36 items-center justify-center rounded-2xl border border-slate-200 bg-white p-3">
                                        <img src={stored} className="max-h-full max-w-full" alt="Tanda tangan tersimpan" />
                                    </div>
                                    <p className="form-hint">Tanda tangan tersimpan di profil Anda. Untuk menggantinya, buka Pengaturan → Tanda Tangan.</p>
                                </div>
                            )}
                            {!stored && !allowDraw && (
                                <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                    {signature?.missingMessage}
                                    <a href={signature?.editUrl} className="mt-2 block font-semibold text-brand-700 hover:underline">
                                        Buka menu Tanda Tangan
                                    </a>
                                </div>
                            )}
                            {allowDraw && mode === 'draw' && (
                                <div>
                                    <div className="keep-white relative rounded-2xl border-2 border-dashed border-slate-300 bg-white">
                                        <canvas ref={canvas} className="h-44 w-full touch-none rounded-2xl" />
                                        {empty && <p className="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-slate-400">Gambar tanda tangan di sini (jari, stylus, atau mouse)</p>}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            pad.current?.clear();
                                            setEmpty(true);
                                        }}
                                        className="mt-2 text-xs font-semibold text-brand-600 hover:underline"
                                    >
                                        Ulangi
                                    </button>
                                </div>
                            )}
                            {errors?.signature_data && <p className="form-error">{errors.signature_data}</p>}
                        </div>

                        {canSign && (
                            <div>
                                <label className="form-label" htmlFor="signature-password">
                                    Kata sandi akun SMART
                                </label>
                                <input id="signature-password" type="password" name="password" className="form-input" required autoComplete="current-password" />
                                <p className="form-hint">Akun dikunci setelah 3 kali salah kata sandi berturut-turut.</p>
                                {errors?.password && <p className="form-error">{errors.password}</p>}
                            </div>
                        )}
                    </div>
                    <ModalFooter>
                        <button type="button" className="btn btn-secondary" onClick={() => setOpen(false)}>
                            Batal
                        </button>
                        <SubmitButton processing={processing} className={buttonClass} disabled={!canSign}>
                            {button}
                        </SubmitButton>
                    </ModalFooter>
                </form>
            </Modal>
        </>
    );
}
