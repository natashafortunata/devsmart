import { Link } from '@inertiajs/react';
import { DeleteButton, Field, FormModal, TableCard, useDialog } from '../../Components/master';
import StatusPill from '../../Components/StatusPill';
import { ReadOnlyNotice } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx } from '../../lib/format';

function ProductFields({ product }) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-3">
                <Field label="Kode produk" htmlFor="product-code">
                    <input id="product-code" name="code" defaultValue={product?.code ?? ''} className="form-input uppercase" placeholder="mis. REG" maxLength={20} required />
                </Field>
                <Field label="Nama produk" htmlFor="product-name" className="sm:col-span-2">
                    <input id="product-name" name="name" defaultValue={product?.name ?? ''} className="form-input" placeholder="mis. Gadai Reguler" required />
                </Field>
            </div>
            {product && (
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" defaultChecked={product.isActive} className="rounded border-slate-300" /> Aktif (dapat dipilih di formulir pengajuan)
                </label>
            )}
        </>
    );
}

function LimitLink({ href, count }) {
    return (
        <Link href={href} className={cx('hover:underline', count ? 'text-brand-600' : 'text-amber-600')}>
            {count ? `${count} baris` : 'Belum diatur'}
        </Link>
    );
}

export default function Products({ products, canEdit, storeUrl }) {
    const dialog = useDialog();
    const editing = dialog.target === true ? null : dialog.target;

    return (
        <AppLayout title="Produk Gadai" subtitle="Produk yang dapat dipilih di formulir pengajuan; batas pinjaman dan rate per produk diatur di Master Pinjaman dan Master Sewa">
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-slate-500">
                    {products.filter((product) => product.isActive).length} produk aktif dari {products.length} produk.
                </p>
                {canEdit && (
                    <button type="button" className="btn btn-primary" onClick={() => dialog.open()}>
                        + Tambah produk
                    </button>
                )}
            </div>

            <TableCard head={['Kode', 'Nama produk', 'Master Pinjaman', 'Master Sewa', 'Pengajuan', 'Status', '']} empty="Belum ada produk gadai." rows={products.length}>
                {products.map((product) => (
                    <tr key={product.id}>
                        <td className="font-mono text-xs">{product.code}</td>
                        <td className="font-medium">{product.name}</td>
                        <td>
                            <LimitLink href={product.loanUrl} count={product.loanCount} />
                        </td>
                        <td>
                            <LimitLink href={product.rateUrl} count={product.rateCount} />
                        </td>
                        <td>{product.submissionsCount}</td>
                        <td>
                            <StatusPill active={product.isActive} />
                        </td>
                        <td className="space-x-1 text-right whitespace-nowrap">
                            {canEdit && (
                                <>
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => dialog.open(product)}>
                                        Ubah
                                    </button>
                                    {product.submissionsCount === 0 && <DeleteButton url={product.destroyUrl} confirm="Hapus produk ini beserta batasnya di Master Pinjaman dan Master Sewa?" />}
                                </>
                            )}
                        </td>
                    </tr>
                ))}
            </TableCard>

            <FormModal open={dialog.isOpen} onClose={dialog.close} title={editing ? `Ubah ${editing.name}` : 'Tambah produk gadai'} action={editing ? editing.updateUrl : storeUrl} method={editing ? 'put' : 'post'}>
                <ProductFields key={editing?.id ?? 'new'} product={editing} />
            </FormModal>
        </AppLayout>
    );
}
