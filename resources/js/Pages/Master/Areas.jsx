import { Link } from '@inertiajs/react';
import { DeleteButton, Field, FilterForm, FormModal, TableCard, submitOnChange, useDialog } from '../../Components/master';
import { Pagination, ReadOnlyNotice } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';

function AreaFields({ area, companies }) {
    return (
        <>
            <Field label="Perusahaan" htmlFor="area-company">
                <select id="area-company" name="company_id" className="form-input" required defaultValue={area?.companyId ?? companies[0]?.id}>
                    {companies.map((company) => (
                        <option key={company.id} value={company.id}>
                            {company.label}
                        </option>
                    ))}
                </select>
            </Field>
            <div className="grid grid-cols-[120px_1fr] gap-3">
                <Field label="Kode area" htmlFor="area-code">
                    <input id="area-code" name="code" defaultValue={area?.code ?? ''} className="form-input" placeholder="mis. 020" />
                </Field>
                <Field label="Nama area" htmlFor="area-name">
                    <input id="area-name" name="name" defaultValue={area?.name ?? ''} className="form-input" required />
                </Field>
            </div>
        </>
    );
}

export default function Areas({ areas, companies, filters, canEdit, storeUrl }) {
    const dialog = useDialog();
    const editing = dialog.target === true ? null : dialog.target;

    return (
        <AppLayout title="Master Area" subtitle="Area per perusahaan; Area Manager menyetujui pengajuan dari cabang di areanya">
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <FilterForm url="/master/area">
                    <select name="company_id" className="form-input max-w-xs" defaultValue={filters.company_id} onChange={submitOnChange} aria-label="Perusahaan">
                        <option value="">Semua perusahaan</option>
                        {companies.map((company) => (
                            <option key={company.id} value={company.id}>
                                {company.label}
                            </option>
                        ))}
                    </select>
                    <input name="q" defaultValue={filters.q} placeholder="Cari nama atau kode area" aria-label="Cari area" className="form-input max-w-xs" />
                </FilterForm>
                {canEdit && (
                    <button type="button" className="btn btn-primary" onClick={() => dialog.open()}>
                        + Tambah area
                    </button>
                )}
            </div>

            <TableCard head={['Kode', 'Nama area', 'Perusahaan', 'Cabang', 'Area Manager', '']} empty="Tidak ada area." rows={areas.data.length}>
                {areas.data.map((area) => (
                    <tr key={area.id}>
                        <td className="font-mono text-xs">{area.code ?? '-'}</td>
                        <td className="font-medium">{area.name}</td>
                        <td>{area.company}</td>
                        <td>
                            <Link href={area.branchesUrl} className="text-brand-600 hover:underline">
                                {area.branchesCount} cabang
                            </Link>
                        </td>
                        <td className="text-xs">{area.managers}</td>
                        <td className="space-x-1 text-right whitespace-nowrap">
                            {canEdit && (
                                <>
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => dialog.open(area)}>
                                        Ubah
                                    </button>
                                    {area.branchesCount === 0 && <DeleteButton url={area.destroyUrl} confirm="Hapus area ini?" />}
                                </>
                            )}
                        </td>
                    </tr>
                ))}
            </TableCard>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={areas} />
            </div>

            <FormModal open={dialog.isOpen} onClose={dialog.close} title={editing ? `Ubah ${editing.name}` : 'Tambah area'} action={editing ? editing.updateUrl : storeUrl} method={editing ? 'put' : 'post'}>
                <AreaFields key={editing?.id ?? 'new'} area={editing} companies={companies} />
            </FormModal>
        </AppLayout>
    );
}
