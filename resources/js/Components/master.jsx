import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { sendAction, useFormSubmit } from '../lib/forms';
import Modal, { ModalFooter, ModalHeader } from './Modal';
import { SubmitButton } from './ui';

/**
 * Bagian bersama halaman Master: filter, dialog tambah/ubah, tombol hapus, dan daftar kesalahan validasi.
 * Isian dialog memakai defaultValue (tidak dikendalikan) seperti formulir Blade sebelumnya; bila validasi gagal,
 * dialog tetap terbuka dengan isian yang sama beserta pesan kesalahannya.
 */

/** Dialog terbuka untuk satu data (ubah) atau `true` (tambah). */
export function useDialog() {
    const [target, setTarget] = useState(null);
    return { target, isOpen: target !== null, open: (value = true) => setTarget(value), close: () => setTarget(null) };
}

/** Daftar kesalahan validasi di dalam dialog, karena kotak kesalahan halaman tertutup dialog. */
export function ErrorSummary() {
    const { errors } = usePage().props;
    const messages = [...new Set(Object.values(errors ?? {}))];
    if (messages.length === 0) {
        return null;
    }
    return (
        <div className="rounded-2xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
            <p className="font-semibold">Ada yang perlu diperbaiki:</p>
            <ul className="mt-1 list-disc space-y-0.5 pl-5">
                {messages.map((message) => (
                    <li key={message}>{message}</li>
                ))}
            </ul>
        </div>
    );
}

/** Dialog formulir tambah/ubah. `method` = post | put. */
export function FormModal({ open, onClose, title, description, action, method = 'post', submitLabel = 'Simpan', maxWidth = 'sm:max-w-lg', children, onSuccess }) {
    const { processing, submit } = useFormSubmit();
    return (
        <Modal open={open} onClose={onClose} maxWidth={maxWidth} labelledBy="form-modal-title" closeOnOutside={false}>
            <form
                onSubmit={(event) =>
                    submit(event, {
                        url: action,
                        method,
                        onSuccess: () => {
                            onClose();
                            onSuccess?.();
                        },
                    })
                }
            >
                <ModalHeader id="form-modal-title" title={title} description={description} onClose={onClose} />
                <div className="space-y-4 px-6 py-5">
                    <ErrorSummary />
                    {children}
                </div>
                <ModalFooter>
                    <button type="button" className="btn btn-secondary" onClick={onClose}>
                        Batal
                    </button>
                    <SubmitButton processing={processing}>{submitLabel}</SubmitButton>
                </ModalFooter>
            </form>
        </Modal>
    );
}

/** Formulir filter (GET) di atas tabel; pilihan dropdown langsung menerapkan filter. */
export function FilterForm({ url, className = 'flex flex-1 flex-wrap gap-2', children }) {
    const { submit } = useFormSubmit();
    return (
        <form className={className} onSubmit={(event) => submit(event, { url, method: 'get' })}>
            {children}
        </form>
    );
}

/** onChange untuk select filter: kirim formulirnya langsung. */
export const submitOnChange = (event) => event.currentTarget.form?.requestSubmit();

/** Tombol hapus dengan konfirmasi. */
export function DeleteButton({ url, confirm = 'Hapus data ini?', label = 'Hapus', className = 'btn btn-secondary btn-sm text-rose-600' }) {
    return (
        <button type="button" className={className} onClick={() => sendAction(url, { method: 'delete', confirm })}>
            {label}
        </button>
    );
}

/** Isian dengan label di atasnya. */
export function Field({ label, htmlFor, hint, required, className, children }) {
    return (
        <div className={className}>
            {label && (
                <label className="form-label" htmlFor={htmlFor}>
                    {label}
                    {required && <span className="text-rose-500">*</span>}
                </label>
            )}
            {children}
            {hint && <p className="form-hint">{hint}</p>}
        </div>
    );
}

/** Logo perusahaan: unggah dengan pratinjau, hapus logo, dan warna cadangan. */
export function LogoField({ company }) {
    const [preview, setPreview] = useState(company?.logoUrl ?? null);
    return (
        <div className="rounded-xl border border-slate-200 p-3">
            <span className="form-label">Logo perusahaan</span>
            <div className="flex items-center gap-3">
                <span className="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    {preview ? <img src={preview} alt="Pratinjau logo" className="h-full w-full object-contain" /> : <span className="text-[10px] text-slate-400">Belum ada</span>}
                </span>
                <input
                    type="file"
                    name="logo"
                    accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                    aria-label="Logo perusahaan"
                    onChange={(event) => event.target.files[0] && setPreview(URL.createObjectURL(event.target.files[0]))}
                    className="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700"
                />
            </div>
            <p className="form-hint">PNG, JPG, atau JPEG, maks. 5 MB. Dipakai pada kop PDF dan tampilan aplikasi.</p>
            {company?.logoUrl && (
                <label className="mt-2 flex items-center gap-2 text-xs text-rose-600">
                    <input type="checkbox" name="remove_logo" value="1" className="rounded border-slate-300" /> Hapus logo
                </label>
            )}
            <label className="mt-2 flex items-center gap-2 text-xs text-slate-600">
                <input type="color" name="logo_color" defaultValue={company?.logoColor ?? '#2d66ab'} className="h-7 w-10 rounded" /> Warna cadangan jika logo belum ada
            </label>
        </div>
    );
}

/** Kotak tabel dengan teks kosong. */
export function TableCard({ head, empty, colSpan, rows, children }) {
    return (
        <div className="card mt-4 overflow-hidden">
            <div className="overflow-x-auto">
                <table className="table-base">
                    <thead>
                        <tr>
                            {head.map((label, index) => (
                                <th key={index}>{label}</th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {rows === 0 && (
                            <tr>
                                <td colSpan={colSpan ?? head.length} className="py-10 text-center text-sm text-slate-500">
                                    {empty}
                                </td>
                            </tr>
                        )}
                        {children}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
