import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteButton } from '../../Components/master';
import { ReadOnlyNotice, RupiahInput, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';
import { cx } from '../../lib/format';

/** Formulir satu baris batas (tambah atau ubah) untuk Master Pinjaman, Master Sewa, dan Master LTV. */
function LimitForm({ config, levels, companyId, groupId, row, url, method = 'post', idPrefix, onDone, className }) {
    const { processing, submit } = useFormSubmit();
    const isNew = method === 'post';
    return (
        <form className={className} onSubmit={(event) => submit(event, { url, method, onSuccess: onDone })}>
            <input type="hidden" name="company_id" value={companyId} />
            <input type="hidden" name={config.group} value={groupId} />
            <select name="level" className="form-input" defaultValue={row?.level ?? levels[0]?.value} aria-label="Jabatan">
                {levels.map((level) => (
                    <option key={level.value} value={level.value}>
                        {level.label}
                    </option>
                ))}
            </select>
            {config.isRupiah ? (
                <>
                    <RupiahInput name={config.min} id={`${idPrefix}_min`} defaultValue={row?.values.min} placeholder={isNew ? 'Batas bawah' : undefined} aria-label="Batas bawah" required />
                    <RupiahInput name={config.max} id={`${idPrefix}_max`} defaultValue={row?.values.max} placeholder={isNew ? 'Batas atas (kosong = tanpa batas)' : 'kosong = tanpa batas'} aria-label="Batas atas" />
                </>
            ) : (
                <>
                    <input type="number" step="0.01" name={config.min} defaultValue={row?.values.min ?? ''} placeholder="Batas bawah" aria-label="Batas bawah" className="form-input" required />
                    <input type="number" step="0.01" name={config.max} defaultValue={row?.values.max ?? ''} placeholder={isNew ? 'Batas atas' : 'kosong = tanpa batas'} aria-label="Batas atas" className="form-input" />
                </>
            )}
            <span className="flex gap-1">
                <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                    {isNew ? 'Tambah' : 'Simpan'}
                </SubmitButton>
                {!isNew && (
                    <button type="button" className="btn btn-secondary btn-sm" onClick={onDone}>
                        Batal
                    </button>
                )}
            </span>
        </form>
    );
}

function Group({ group, config, levels, companyId, canEdit, storeUrl }) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState(null);
    const [formKey, setFormKey] = useState(0);

    return (
        <div id={`grup-${group.id}`} className="card scroll-mt-24 overflow-hidden">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 className="font-semibold text-slate-900">
                    {group.name}
                    {!group.active && <span className="ml-2 text-xs font-normal text-slate-400">(nonaktif)</span>}
                </h3>
                {canEdit && (
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setAdding(!adding)}>
                        + Baris
                    </button>
                )}
            </div>
            <table className="table-base">
                <thead>
                    <tr>
                        <th>Jabatan</th>
                        <th>Batas bawah</th>
                        <th>Batas atas</th>
                        <th />
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                    {group.rows.length === 0 && (
                        <tr>
                            <td colSpan={4} className="py-6 text-center text-xs text-slate-500">
                                Belum ada baris.
                            </td>
                        </tr>
                    )}
                    {group.rows.map((row) =>
                        editing === row.id ? (
                            <tr key={row.id}>
                                <td colSpan={4} className="bg-brand-50/50">
                                    <LimitForm
                                        config={config}
                                        levels={levels}
                                        companyId={companyId}
                                        groupId={group.id}
                                        row={row}
                                        url={row.updateUrl}
                                        method="put"
                                        idPrefix={`row_${row.id}`}
                                        onDone={() => setEditing(null)}
                                        className="grid gap-2 sm:grid-cols-[1.3fr_1fr_1fr_auto]"
                                    />
                                </td>
                            </tr>
                        ) : (
                            <tr key={row.id}>
                                <td colSpan={4} className="p-0">
                                    <div className="grid grid-cols-[1.3fr_1fr_1fr_auto] items-center gap-2 px-4 py-3">
                                        <span className={cx('font-medium', row.isNormal && 'text-emerald-700')}>{row.position}</span>
                                        <span>{row.min}</span>
                                        <span>{row.max}</span>
                                        <span className="flex gap-1">
                                            {canEdit && (
                                                <>
                                                    <button type="button" className="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" onClick={() => setEditing(row.id)}>
                                                        Ubah
                                                    </button>
                                                    <DeleteButton url={row.destroyUrl} confirm="Hapus baris ini?" className="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" />
                                                </>
                                            )}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        ),
                    )}
                </tbody>
            </table>
            {canEdit && adding && (
                <LimitForm
                    key={formKey}
                    config={config}
                    levels={levels}
                    companyId={companyId}
                    groupId={group.id}
                    url={storeUrl}
                    idPrefix={`new_${group.id}`}
                    onDone={() => setFormKey(formKey + 1)}
                    className="grid gap-2 border-t border-slate-100 bg-slate-50 p-4 sm:grid-cols-[1.3fr_1fr_1fr_auto]"
                />
            )}
        </div>
    );
}

export default function Deviation({ type, config, companies, companyId, groups, levels, canEdit, storeUrl }) {
    return (
        <AppLayout title={config.title} subtitle={config.subtitle}>
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-wrap gap-2">
                    {companies.map((item) => (
                        <Link key={item.id} href={item.url} className={cx('rounded-full px-3.5 py-1.5 text-sm font-semibold', item.id === companyId ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50')}>
                            {item.code}
                        </Link>
                    ))}
                </div>
                <p className="text-xs text-slate-500">Perubahan dicatat di Log Audit dan berlaku untuk pengajuan berikutnya.</p>
            </div>

            <div className="mt-5 grid gap-5 lg:grid-cols-2">
                {groups.map((group) => (
                    <Group key={`${type}-${companyId}-${group.id}`} group={group} config={config} levels={levels} companyId={companyId} canEdit={canEdit} storeUrl={storeUrl} />
                ))}
            </div>
        </AppLayout>
    );
}
