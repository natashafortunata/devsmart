import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteButton } from '../../Components/master';
import { Pagination, ReadOnlyNotice, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';

function Options({ items }) {
    return items.map((item) => (
        <option key={item.id} value={item.id}>
            {item.label}
        </option>
    ));
}

function DelegationForm({ branchHeads, fromApprovers, penaksir, toApprovers, today, defaultEnd, storeUrl }) {
    const { errors } = usePage().props;
    const [formKey, setFormKey] = useState(0);
    const { processing, submit } = useFormSubmit();

    return (
        <form key={formKey} onSubmit={(event) => submit(event, { url: storeUrl, onSuccess: () => setFormKey(formKey + 1) })} className="card space-y-4 p-5 lg:self-start">
            <h3 className="font-semibold">Atur delegasi</h3>
            <div>
                <label className="form-label" htmlFor="from_user_id">
                    Pejabat yang cuti/berhalangan
                </label>
                <select id="from_user_id" name="from_user_id" className="form-input" required>
                    {branchHeads.length > 0 && (
                        <optgroup label="Kepala Cabang (pengaju)">
                            <Options items={branchHeads} />
                        </optgroup>
                    )}
                    <optgroup label="Approver">
                        <Options items={fromApprovers} />
                    </optgroup>
                </select>
            </div>
            <div>
                <label className="form-label" htmlFor="to_user_id">
                    Penerima delegasi
                </label>
                <select id="to_user_id" name="to_user_id" className="form-input" required>
                    {penaksir.length > 0 && (
                        <optgroup label="Penaksir (pengganti Kepala Cabang)">
                            <Options items={penaksir} />
                        </optgroup>
                    )}
                    <optgroup label="Approver">
                        <Options items={toApprovers} />
                    </optgroup>
                </select>
                {errors.to_user_id && <p className="mt-1 text-xs text-rose-600">{errors.to_user_id}</p>}
            </div>
            <div className="grid grid-cols-2 gap-3">
                <div>
                    <label className="form-label" htmlFor="starts_on">
                        Mulai
                    </label>
                    <input id="starts_on" type="date" name="starts_on" defaultValue={today} className="form-input" required />
                </div>
                <div>
                    <label className="form-label" htmlFor="ends_on">
                        Selesai
                    </label>
                    <input id="ends_on" type="date" name="ends_on" defaultValue={defaultEnd} className="form-input" required />
                </div>
            </div>
            <div>
                <label className="form-label" htmlFor="reason">
                    Alasan
                </label>
                <input id="reason" name="reason" placeholder="mis. cuti tahunan" className="form-input" />
            </div>
            <SubmitButton processing={processing} className="btn btn-primary w-full">
                Simpan delegasi
            </SubmitButton>
            <div className="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                <p className="font-semibold">Acuan pejabat alternatif</p>
                <ul className="mt-1 list-disc space-y-0.5 pl-4">
                    <li>Kepala Cabang → Penaksir (cabang sama), Area Manager, atau AOM, yang lalu mengajukan atas nama cabang</li>
                    <li>Area Manager → Area Operation Manager</li>
                    <li>GM Sales &amp; Distribution → GM Operasional (dirangkap Direktur PT GCDA; atur di jabatan tambahan pengguna)</li>
                    <li>Direktur Utama → Direktur Keuangan bersama GM S&amp;D / GM Operasional (GCDA: Direktur Bisnis &amp; Operasional)</li>
                    <li>Direksi PT (mis. Direktur Utama atau Direktur GCDA) → Direktur PT lain atau alternatif di perusahaan yang sama</li>
                    <li>Direktur Bisnis &amp; Operasional → Direktur Utama atau Direktur Keuangan</li>
                </ul>
            </div>
        </form>
    );
}

export default function Delegations({ delegations, canEdit, ...formProps }) {
    return (
        <AppLayout title="Delegasi" subtitle="Pengganti Kepala Cabang dan approver yang berhalangan (Surat Edaran 031/PT GHA-DIR/VII/2025). Dokumen tampil dengan nama pejabat yang menandatangani, tanpa penanda delegasi.">
            <ReadOnlyNotice show={!canEdit} />
            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {canEdit && <DelegationForm {...formProps} />}

                <div className="card overflow-hidden lg:col-span-2">
                    <table className="table-base">
                        <thead>
                            <tr>
                                <th>Dari</th>
                                <th>Kepada</th>
                                <th>Periode</th>
                                <th>Status</th>
                                {canEdit && <th />}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {delegations.data.length === 0 && (
                                <tr>
                                    <td colSpan={5} className="py-10 text-center text-sm text-slate-500">
                                        Belum ada delegasi.
                                    </td>
                                </tr>
                            )}
                            {delegations.data.map((delegation) => (
                                <tr key={delegation.id}>
                                    <td>
                                        {delegation.from}
                                        <p className="text-xs text-slate-500">{delegation.fromDetail}</p>
                                    </td>
                                    <td>
                                        {delegation.to}
                                        <p className="text-xs text-slate-500">{delegation.toDetail}</p>
                                    </td>
                                    <td className="text-xs whitespace-nowrap">
                                        {delegation.period}
                                        <p className="text-slate-500">{delegation.reason}</p>
                                    </td>
                                    <td>{delegation.active ? <span className="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span> : <span className="badge bg-slate-100 text-slate-500 ring-slate-300">Tidak aktif</span>}</td>
                                    {canEdit && (
                                        <td className="text-right">
                                            <DeleteButton url={delegation.destroyUrl} confirm="Hapus delegasi ini?" className="text-xs font-semibold text-rose-600 hover:underline" />
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={delegations} />
            </div>
        </AppLayout>
    );
}
