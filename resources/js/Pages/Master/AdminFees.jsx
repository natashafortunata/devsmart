import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteButton } from '../../Components/master';
import { ReadOnlyNotice, RupiahInput, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';
import { cx } from '../../lib/format';

function FeeForm({ url, method = 'post', companyId, productId, values, idPrefix, submitLabel, onDone, className }) {
    const { processing, submit } = useFormSubmit();
    return (
        <form className={className} onSubmit={(event) => submit(event, { url, method, onSuccess: onDone })}>
            <input type="hidden" name="company_id" value={companyId} />
            <input type="hidden" name="product_id" value={productId} />
            <RupiahInput name="min_amount" id={`${idPrefix}_min`} defaultValue={values?.min_amount} placeholder="Uang pinjaman dari" aria-label="Uang pinjaman dari" required />
            <RupiahInput name="max_amount" id={`${idPrefix}_max`} defaultValue={values?.max_amount} placeholder="Sampai (kosong = tanpa batas)" aria-label="Uang pinjaman sampai" />
            <RupiahInput name="fee" id={`${idPrefix}_fee`} defaultValue={values?.fee} placeholder="Biaya administrasi" aria-label="Biaya administrasi" required />
            <span className="flex gap-1">
                <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                    {submitLabel}
                </SubmitButton>
                {method !== 'post' && (
                    <button type="button" className="btn btn-secondary btn-sm" onClick={onDone}>
                        Batal
                    </button>
                )}
            </span>
        </form>
    );
}

function ProductFees({ product, companyId, canEdit, storeUrl }) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState(null);
    const [formKey, setFormKey] = useState(0);

    return (
        <div className="card overflow-hidden">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 className="font-semibold text-slate-900">
                    {product.label}
                    {!product.isActive && <span className="ml-2 text-xs font-normal text-slate-400">(nonaktif)</span>}
                </h3>
                {canEdit && (
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setAdding(!adding)}>
                        + Golongan
                    </button>
                )}
            </div>
            <table className="table-base">
                <thead>
                    <tr>
                        <th className="w-12">Gol</th>
                        <th>Uang pinjaman</th>
                        <th className="text-right">Biaya administrasi</th>
                        <th />
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                    {product.rows.length === 0 && (
                        <tr>
                            <td colSpan={4} className="py-6 text-center text-xs text-slate-500">
                                Belum ada golongan. Biaya administrasi tidak tampil otomatis untuk produk ini.
                            </td>
                        </tr>
                    )}
                    {product.rows.map((row, index) =>
                        editing === row.id ? (
                            <tr key={row.id}>
                                <td colSpan={4} className="bg-brand-50/50">
                                    <FeeForm
                                        url={row.updateUrl}
                                        method="put"
                                        companyId={companyId}
                                        productId={product.id}
                                        values={row.values}
                                        idPrefix={`fee_${row.id}`}
                                        submitLabel="Simpan"
                                        onDone={() => setEditing(null)}
                                        className="grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto]"
                                    />
                                </td>
                            </tr>
                        ) : (
                            <tr key={row.id}>
                                <td colSpan={4} className="p-0">
                                    <div className="grid grid-cols-[3rem_1fr_9rem_auto] items-center gap-2 px-4 py-2.5">
                                        <span className="font-mono text-xs">{index + 1}</span>
                                        <span>{row.range}</span>
                                        <span className="text-right font-semibold">{row.fee}</span>
                                        <span className="flex gap-1">
                                            {canEdit && (
                                                <>
                                                    <button type="button" className="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" onClick={() => setEditing(row.id)}>
                                                        Ubah
                                                    </button>
                                                    <DeleteButton url={row.destroyUrl} confirm="Hapus golongan ini?" className="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" />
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
                <FeeForm
                    key={formKey}
                    url={storeUrl}
                    companyId={companyId}
                    productId={product.id}
                    idPrefix={`new_${product.id}`}
                    submitLabel="Tambah"
                    onDone={() => setFormKey(formKey + 1)}
                    className="grid gap-2 border-t border-slate-100 bg-slate-50 p-4 sm:grid-cols-[1fr_1fr_1fr_auto]"
                />
            )}
        </div>
    );
}

export default function AdminFees({ companies, companyId, products, canEdit, storeUrl }) {
    return (
        <AppLayout
            title="Master Biaya Administrasi"
            subtitle="Tiering biaya administrasi per golongan uang pinjaman (SE 018/PT. GHA-DIR/IV/2026). Biaya di bawah ketentuan menjadi Deviasi Biaya Administrasi yang disetujui sampai GM Sales & Distribution."
        >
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

            <div className="mt-5 grid gap-5 xl:grid-cols-2">
                {products.map((product) => (
                    <ProductFees key={`${companyId}-${product.id}`} product={product} companyId={companyId} canEdit={canEdit} storeUrl={storeUrl} />
                ))}
            </div>
        </AppLayout>
    );
}
