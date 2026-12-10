import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useFormSubmit } from '../lib/forms';
import Modal, { ModalFooter, ModalHeader } from './Modal';
import { SubmitButton } from './ui';

/** Dialog berisi satu catatan wajib (kembalikan untuk revisi, tolak). */
export default function NoteModal({ action, title, button, buttonClass = 'btn btn-secondary', label = 'Catatan', description }) {
    const { errors } = usePage().props;
    const [open, setOpen] = useState(false);
    const { processing, submit } = useFormSubmit();
    const id = `note-${title.replace(/\W+/g, '-').toLowerCase()}`;

    return (
        <>
            <button type="button" className={buttonClass} onClick={() => setOpen(true)}>
                {button}
            </button>
            <Modal open={open} onClose={() => setOpen(false)} labelledBy={`${id}-title`}>
                <form onSubmit={(event) => submit(event, { url: action, onSuccess: () => setOpen(false) })}>
                    <ModalHeader id={`${id}-title`} title={title} description={description} />
                    <div className="px-6 py-5">
                        <label className="form-label" htmlFor={id}>
                            {label}
                        </label>
                        <textarea id={id} name="note" rows={4} className="form-input" required />
                        {errors?.note && <p className="form-error">{errors.note}</p>}
                    </div>
                    <ModalFooter>
                        <button type="button" className="btn btn-secondary" onClick={() => setOpen(false)}>
                            Batal
                        </button>
                        <SubmitButton processing={processing} className={buttonClass}>
                            {button}
                        </SubmitButton>
                    </ModalFooter>
                </form>
            </Modal>
        </>
    );
}
