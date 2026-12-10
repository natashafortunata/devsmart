import { useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';
import { cx } from '../lib/format';

/**
 * Dialog dasar: latar gelap, tutup dengan Escape atau klik di luar, muncul dari bawah layar di ponsel.
 * `sheet` = gaya lembar bawah (ponsel) dengan sudut atas membulat; tanpa `sheet` dialog di tengah layar.
 */
export default function Modal({ open, onClose, children, maxWidth = 'sm:max-w-lg', sheet = true, labelledBy, role = 'dialog', closeOnOutside = true, className = '' }) {
    const panel = useRef(null);

    useEffect(() => {
        if (!open) {
            return undefined;
        }
        const onKey = (event) => {
            if (event.key === 'Escape') {
                onClose?.();
            }
        };
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return createPortal(
        <div
            className={cx('fixed inset-0 z-50 flex justify-center bg-slate-900/50', sheet ? 'items-end sm:items-center sm:p-4' : 'items-center p-4')}
            onMouseDown={(event) => {
                if (closeOnOutside && panel.current && !panel.current.contains(event.target)) {
                    onClose?.();
                }
            }}
        >
            <div
                ref={panel}
                role={role}
                aria-modal="true"
                aria-labelledby={labelledBy}
                className={cx('modal-panel max-h-[95vh] w-full overflow-y-auto bg-white shadow-2xl', sheet ? 'rounded-t-3xl sm:rounded-3xl' : 'rounded-3xl', maxWidth, className)}
            >
                {children}
            </div>
        </div>,
        document.body,
    );
}

/** Kepala dialog: judul dan keterangan opsional. */
export function ModalHeader({ id, title, description, onClose }) {
    return (
        <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
            <div>
                <h3 id={id} className="text-lg font-semibold text-slate-900">{title}</h3>
                {description && <p className="mt-1 text-sm text-slate-500">{description}</p>}
            </div>
            {onClose && (
                <button type="button" className="rounded-lg p-1 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600" onClick={onClose} aria-label="Tutup">
                    &times;
                </button>
            )}
        </div>
    );
}

/** Kaki dialog: tombol aksi rata kanan. */
export function ModalFooter({ children }) {
    return <div className="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:rounded-b-3xl">{children}</div>;
}
