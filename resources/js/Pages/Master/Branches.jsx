import { Link } from '@inertiajs/react';
import { Field, FilterForm, FormModal, TableCard, submitOnChange, useDialog } from '../../Components/master';
import { Pagination, ReadOnlyNotice } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';

function BranchFields({ branch, areas }) {
    return (
        <>
            <Field label="Area" htmlFor="branch-area" hint="Perusahaan cabang mengikuti area yang dipilih.">
                <select id="branch-area" name="area_id" className="form-input" required defaultValue={branch?.areaId ?? areas[0]?.id}>
                    {areas.map((area) => (
                        <option key={area.id} value={area.id}>
                            {area.fullLabel}
                        </option>
                    ))}
                </select>
            </Field>
            <div className="grid grid-cols-[140px_1fr] gap-3">
                <Field label="Kode cabang" htmlFor="branch-code">
                    <input id="branch-code" name="code" defaultValue={branch?.code ?? ''} className="form-input" placeholder="mis. C01011" required />
                </Field>
                <Field label="Nama cabang" htmlFor="branch-name">
                    <input id="branch-name" name="name" defaultValue={branch?.name ?? ''} className="form-input" placeholder="mis. Cabang Jeneponto" required />
                </Field>
            </div>
            <Field label="Alamat" htmlFor="branch-address">
                <input id="branch-address" name="address" defaultValue={branch?.address ?? ''} className="form-input" />
            </Field>
        </>
    );
}

export default function Branches({ branches, companies, areas, filters, canEdit, storeUrl }) {
    const dialog = useDialog();
    const editing = dialog.target === true ? null : dialog.target;
    const filterAreas = filters.company_id ? areas.filter((area) => area.companyId === filters.company_id) : areas;

    return (
        <AppLayout title="Master Cabang" subtitle="Kode cabang dipakai pada nomor memo DEV/YYMM/[KODE CABANG]/XXX">
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <FilterForm url="/master/cabang">
                    <select name="company_id" className="form-input max-w-[14rem]" defaultValue={filters.company_id} onChange={submitOnChange} aria-label="Perusahaan">
                        <option value="">Semua perusahaan</option>
                        {companies.map((company) => (
                            <option key={company.id} value={company.id}>
                                {company.code}
                            </option>
                        ))}
                    </select>
                    <select key={filters.company_id} name="area_id" className="form-input max-w-[16rem]" defaultValue={filters.area_id} onChange={submitOnChange} aria-label="Area">
                        <option value="">Semua area</option>
                        {filterAreas.map((area) => (
                            <option key={area.id} value={area.id}>
                                {area.label}
                            </option>
                        ))}
                    </select>
                    <input name="q" defaultValue={filters.q} placeholder="Cari nama atau kode cabang" aria-label="Cari cabang" className="form-input max-w-xs" />
                </FilterForm>
                <div className="flex gap-2">
                    <Link href="/master/area" className="btn btn-secondary">
                        Master Area
                    </Link>
                    {canEdit && (
                        <button type="button" className="btn btn-primary" onClick={() => dialog.open()}>
                            + Tambah cabang
                        </button>
                    )}
                </div>
            </div>

            <TableCard head={['Kode', 'Nama cabang', 'Area', 'Perusahaan', 'Alamat', '']} empty="Tidak ada cabang yang cocok." rows={branches.data.length}>
                {branches.data.map((branch) => (
                    <tr key={branch.id}>
                        <td className="font-mono text-xs">{branch.code}</td>
                        <td className="font-medium">{branch.name}</td>
                        <td>{branch.area}</td>
                        <td>{branch.company}</td>
                        <td className="text-xs text-slate-500">{branch.address || '-'}</td>
                        <td className="text-right whitespace-nowrap">
                            {canEdit && (
                                <button type="button" className="btn btn-secondary btn-sm" onClick={() => dialog.open(branch)}>
                                    Ubah
                                </button>
                            )}
                        </td>
                    </tr>
                ))}
            </TableCard>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={branches} />
            </div>

            <FormModal open={dialog.isOpen} onClose={dialog.close} title={editing ? `Ubah ${editing.name}` : 'Tambah cabang'} action={editing ? editing.updateUrl : storeUrl} method={editing ? 'put' : 'post'}>
                <BranchFields key={editing?.id ?? 'new'} branch={editing} areas={areas} />
            </FormModal>
        </AppLayout>
    );
}
