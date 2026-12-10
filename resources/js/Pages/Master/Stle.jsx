import { useState } from 'react';
import { DeleteButton } from '../../Components/master';
import { ReadOnlyNotice, RupiahInput, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';

function AddStle({ company, today, storeUrl }) {
    const [formKey, setFormKey] = useState(0);
    const { processing, submit } = useFormSubmit();
    return (
        <form key={formKey} onSubmit={(event) => submit(event, { url: storeUrl, onSuccess: () => setFormKey(formKey + 1) })} className="mt-4 grid grid-cols-[1fr_1fr_auto] gap-2">
            <input type="hidden" name="company_id" value={company.id} />
            <RupiahInput name="value" id={`stle_value_${company.id}`} placeholder="STLE baru" aria-label={`STLE baru ${company.code}`} required />
            <input type="date" name="effective_from" defaultValue={today} className="form-input" aria-label="Tanggal berlaku" required />
            <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                Simpan
            </SubmitButton>
        </form>
    );
}

export default function Stle({ companies, today, canEdit, storeUrl }) {
    return (
        <AppLayout title="Master STLE" subtitle="STLE normal per perusahaan (Rp per gram). Deviasi STLE masih ditunda; jika diaktifkan, semua Deviasi STLE disetujui sampai Direktur Utama GHA.">
            <ReadOnlyNotice show={!canEdit} />
            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {companies.map((company) => (
                    <div key={company.id} className="card p-5">
                        <div className="flex items-center justify-between">
                            <h3 className="font-semibold">{company.name}</h3>
                            <span className="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold">{company.code}</span>
                        </div>
                        <p className="mt-3 text-xs text-slate-500">STLE berlaku saat ini</p>
                        <p className="text-2xl font-bold text-brand-700">{company.current}</p>
                        <ul className="mt-4 space-y-1.5 text-sm">
                            {company.values.map((stle) => (
                                <li key={stle.id} className="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5">
                                    <span>
                                        {stle.value} <span className="text-xs text-slate-500">· mulai {stle.from}</span>
                                    </span>
                                    {canEdit && <DeleteButton url={stle.destroyUrl} confirm="Hapus nilai STLE ini?" className="text-xs text-slate-400 hover:text-rose-600" />}
                                </li>
                            ))}
                        </ul>
                        {canEdit && <AddStle company={company} today={today} storeUrl={storeUrl} />}
                    </div>
                ))}
            </div>
        </AppLayout>
    );
}
