import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteButton, Field, FormModal, TableCard, useDialog } from '../../Components/master';
import StatusPill from '../../Components/StatusPill';
import { ReadOnlyNotice } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx } from '../../lib/format';

function CategoryFields({ category, nextOrder, preciousMetalKarat, maxKarat, hpsTypes }) {
    const [hpsType, setHpsType] = useState(category?.hpsType ?? '');
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-4">
                <Field label="No. urut" htmlFor="category-order">
                    <input id="category-order" type="number" name="sort_order" defaultValue={category?.sortOrder ?? nextOrder} min="1" max="999" className="form-input" required />
                </Field>
                <Field label="Nama kategori" htmlFor="category-name" className="sm:col-span-3">
                    <input id="category-name" name="name" defaultValue={category?.name ?? ''} className="form-input" placeholder="mis. Perhiasan produk Hartadinata" required />
                </Field>
            </div>
            <Field label="Penilaian taksiran" htmlFor="category-hps-type">
                <select id="category-hps-type" name="hps_type" value={hpsType} onChange={(event) => setHpsType(event.target.value)} className="form-input">
                    <option value="">Emas: karatase dan berat (STLE)</option>
                    {hpsTypes.map((type) => (
                        <option key={type.value} value={type.value}>
                            HPS {type.label}: harga pasar dari Master HPS
                        </option>
                    ))}
                </select>
                <p className="mt-1 text-xs text-slate-500">Kategori HPS tidak mengisi nama/uraian, karatase, dan berat; barang dipilih dari Master HPS dan taksiran = harga HPS × jumlah.</p>
            </Field>
            {!hpsType && (
                <>
                    <div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Karatase mulai" htmlFor="category-karat-from">
                                <input id="category-karat-from" type="number" name="karat_from" defaultValue={category?.karatFrom ?? ''} min="1" max={maxKarat} step="1" className="form-input" placeholder="1" />
                            </Field>
                            <Field label="Karatase sampai" htmlFor="category-karat-to">
                                <input id="category-karat-to" type="number" name="karat_to" defaultValue={category?.karatTo ?? ''} min="1" max={maxKarat} step="1" className="form-input" placeholder={String(maxKarat)} />
                            </Field>
                        </div>
                        <p className="mt-1 text-xs text-slate-500">Batas karatase yang boleh diinput di formulir pengajuan. Kosongkan untuk 1 sampai {maxKarat} karat (karat maksimal). Tidak berlaku untuk logam mulia.</p>
                    </div>
                    <label className="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="is_precious_metal" value="1" defaultChecked={category?.isPreciousMetal ?? false} className="mt-0.5 rounded border-slate-300" />
                        <span>Logam mulia (LM): karatase tetap {preciousMetalKarat} karat dan tidak dapat diubah di formulir pengajuan</span>
                    </label>
                </>
            )}
            {category && (
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" defaultChecked={category.isActive} className="rounded border-slate-300" /> Aktif (dapat dipilih di formulir pengajuan)
                </label>
            )}
        </>
    );
}

export default function Categories({ categories, nextOrder, preciousMetalKarat, maxKarat, hpsTypes, canEdit, storeUrl }) {
    const dialog = useDialog();
    const editing = dialog.target === true ? null : dialog.target;

    return (
        <AppLayout title="Kategori Barang Jaminan" subtitle="Kategori yang dipilih untuk setiap barang jaminan; batas LTV per kategori diatur di Master LTV">
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-slate-500">
                    {categories.filter((category) => category.isActive).length} kategori aktif dari {categories.length} kategori.
                </p>
                {canEdit && (
                    <button type="button" className="btn btn-primary" onClick={() => dialog.open()}>
                        + Tambah kategori
                    </button>
                )}
            </div>

            <TableCard head={['No. urut', 'Nama kategori', 'Master LTV', 'Barang di pengajuan', 'Status', '']} empty="Belum ada kategori barang jaminan." rows={categories.length}>
                {categories.map((category) => (
                    <tr key={category.id}>
                        <td className="font-mono text-xs">{category.sortOrder}</td>
                        <td className="font-medium">
                            {category.name}
                            {category.hpsType ? (
                                <span className="badge ml-2 bg-sky-50 text-sky-700 ring-sky-300">HPS {category.hpsLabel}</span>
                            ) : category.isPreciousMetal ? (
                                <span className="badge ml-2 bg-amber-50 text-amber-700 ring-amber-300">LM · {preciousMetalKarat} karat</span>
                            ) : (
                                <span className="badge ml-2 bg-slate-50 text-slate-600 ring-slate-300">
                                    Karatase {category.karatRange[0]}–{category.karatRange[1]}
                                </span>
                            )}
                        </td>
                        <td>
                            <Link href={category.ltvUrl} className={cx('hover:underline', category.ltvCount ? 'text-brand-600' : 'text-amber-600')}>
                                {category.ltvCount ? `${category.ltvCount} baris` : 'Belum diatur'}
                            </Link>
                        </td>
                        <td>{category.usedCount}</td>
                        <td>
                            <StatusPill active={category.isActive} />
                        </td>
                        <td className="space-x-1 text-right whitespace-nowrap">
                            {canEdit && (
                                <>
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => dialog.open(category)}>
                                        Ubah
                                    </button>
                                    {category.usedCount === 0 && <DeleteButton url={category.destroyUrl} confirm="Hapus kategori ini beserta batasnya di Master LTV?" />}
                                </>
                            )}
                        </td>
                    </tr>
                ))}
            </TableCard>

            <FormModal open={dialog.isOpen} onClose={dialog.close} title={editing ? 'Ubah kategori' : 'Tambah kategori barang jaminan'} action={editing ? editing.updateUrl : storeUrl} method={editing ? 'put' : 'post'}>
                <CategoryFields key={editing?.id ?? 'new'} category={editing} nextOrder={nextOrder} preciousMetalKarat={preciousMetalKarat} maxKarat={maxKarat} hpsTypes={hpsTypes} />
            </FormModal>
        </AppLayout>
    );
}
