import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { TableCard } from '../../Components/master';
import { Pagination, ReadOnlyNotice, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { cx, formatNumber } from '../../lib/format';
import { useFormSubmit } from '../../lib/forms';

function UploadForm({ label, uploadUrl }) {
    const [formKey, setFormKey] = useState(0);
    const { processing, submit } = useFormSubmit();
    return (
        <form key={formKey} onSubmit={(event) => submit(event, { url: uploadUrl, onSuccess: () => setFormKey(formKey + 1) })} className="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center">
            <input type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" className="form-input sm:max-w-md" aria-label={`Berkas HPS ${label}`} required />
            <SubmitButton processing={processing}>Upload HPS {label}</SubmitButton>
        </form>
    );
}

export default function Hps({ type, types, label, search, prices, active, history, columns, templateUrl, uploadUrl, canEdit }) {
    const isLaptop = type === 'laptop';
    const head = ['NAMA PT', 'Merk', 'Type', 'Series', 'RAM', 'Storage', ...(isLaptop ? ['Type storage', 'VGA', 'Tahun'] : []), 'Harga'];
    const [query, setQuery] = useState(search);
    const find = (event) => {
        event.preventDefault();
        router.get(window.location.pathname, { jenis: type, cari: query || undefined }, { preserveState: true, replace: true });
    };

    return (
        <AppLayout title="Master HPS" subtitle="Harga Pasar Setempat Handphone dan Laptop untuk menaksir barang jaminan elektronik. Upload terbaru menggantikan data sebelumnya.">
            <ReadOnlyNotice show={!canEdit} />

            <nav className="flex gap-2" aria-label="Jenis HPS">
                {types.map((item) => (
                    <Link key={item.value} href={item.href} className={cx('rounded-xl px-4 py-2 text-sm font-semibold', item.value === type ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50')}>
                        HPS {item.label} <span className={cx('ml-1 text-xs', item.value === type ? 'text-brand-100' : 'text-slate-400')}>{formatNumber(item.count)}</span>
                    </Link>
                ))}
            </nav>

            <div className="card mt-4 p-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 className="font-semibold text-slate-900">Data HPS {label} yang berlaku</h3>
                        {active ? (
                            <p className="mt-1 text-sm text-slate-600">
                                {formatNumber(active.rows)} baris dari <span className="font-medium">{active.fileName}</span> · diupload {active.uploadedBy} · {active.uploadedAt}
                            </p>
                        ) : (
                            <p className="mt-1 text-sm text-amber-700">Belum ada data HPS {label}. Barang jaminan {label} belum dapat ditaksir sebelum HPS diupload.</p>
                        )}
                    </div>
                    <a href={templateUrl} className="btn btn-secondary shrink-0">
                        Unduh format upload {label}
                    </a>
                </div>
                <p className="mt-3 text-xs text-slate-500">
                    Kolom format {label}: {columns.join(', ')}. NAMA PT diisi ALL (berlaku semua PT) atau kode PT. Setiap upload menggantikan seluruh HPS {label} sebelumnya: data lama otomatis nonaktif, sedangkan pengajuan yang sudah memakainya tetap menyimpan harga saat pengajuan.
                </p>
                {canEdit && <UploadForm label={label} uploadUrl={uploadUrl} />}
            </div>

            <form onSubmit={find} className="mt-6 flex gap-2">
                <input type="search" value={query} onChange={(event) => setQuery(event.target.value)} className="form-input sm:max-w-sm" placeholder="Cari merk, type, atau series" aria-label="Cari HPS" />
                <button type="submit" className="btn btn-secondary">
                    Cari
                </button>
            </form>

            <TableCard head={head} empty={search ? 'Tidak ada HPS yang cocok dengan pencarian.' : `Belum ada data HPS ${label} yang aktif.`} rows={prices.data.length}>
                {prices.data.map((price) => (
                    <tr key={price.id}>
                        <td className="text-xs font-semibold">{price.company}</td>
                        <td>{price.brand}</td>
                        <td className="font-medium">{price.model}</td>
                        <td>{price.series}</td>
                        <td>{price.ram}</td>
                        <td>{price.storage}</td>
                        {isLaptop && (
                            <>
                                <td>{price.storageType}</td>
                                <td>{price.vga}</td>
                                <td>{price.year}</td>
                            </>
                        )}
                        <td className="text-right font-semibold whitespace-nowrap">{price.price}</td>
                    </tr>
                ))}
            </TableCard>
            <Pagination paginator={prices} />

            <h3 className="mt-8 font-semibold text-slate-900">Riwayat upload HPS {label}</h3>
            <TableCard head={['Diupload', 'Berkas', 'Jumlah baris', 'Oleh', 'Status']} empty={`Belum pernah upload HPS ${label}.`} rows={history.length}>
                {history.map((upload) => (
                    <tr key={upload.id}>
                        <td className="whitespace-nowrap">{upload.uploadedAt}</td>
                        <td>{upload.fileName}</td>
                        <td>{formatNumber(upload.rows)}</td>
                        <td>{upload.uploadedBy}</td>
                        <td>
                            <span className={cx('badge', upload.isActive ? 'bg-emerald-50 text-emerald-700 ring-emerald-300' : 'bg-slate-50 text-slate-500 ring-slate-300')}>{upload.isActive ? 'Aktif' : 'Nonaktif'}</span>
                        </td>
                    </tr>
                ))}
            </TableCard>
        </AppLayout>
    );
}
