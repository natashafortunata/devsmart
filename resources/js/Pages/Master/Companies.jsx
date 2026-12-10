import { useState } from 'react';
import { ErrorSummary, LogoField } from '../../Components/master';
import { CompanyLogo, ReadOnlyNotice, SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';
import { cx } from '../../lib/format';

function CompanyFields({ company }) {
    return (
        <>
            <div className="grid grid-cols-[100px_1fr] gap-2">
                <input name="code" defaultValue={company?.code ?? ''} placeholder="Kode" aria-label="Kode perusahaan" className="form-input" required />
                <input name="name" defaultValue={company?.name ?? ''} placeholder="Nama perusahaan" aria-label="Nama perusahaan" className="form-input" required />
            </div>
            <input name="address" defaultValue={company?.address ?? ''} placeholder="Alamat" aria-label="Alamat" className="form-input" />
            <LogoField company={company} />
            <label className="flex items-center gap-2 text-sm">
                <input type="checkbox" name="director_has_access" value="1" defaultChecked={company ? company.directorHasAccess : true} className="rounded border-slate-300" /> Direktur PT memakai akun SMART
            </label>
        </>
    );
}

function CompanyCard({ company, canEdit }) {
    const [editing, setEditing] = useState(false);
    const { processing, submit } = useFormSubmit();

    if (editing) {
        return (
            <form className="card space-y-3 p-5" onSubmit={(event) => submit(event, { url: company.updateUrl, method: 'put', onSuccess: () => setEditing(false) })}>
                <ErrorSummary />
                <CompanyFields company={company} />
                <input type="hidden" name="is_active" value="1" />
                <div className="flex gap-2">
                    <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                        Simpan
                    </SubmitButton>
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setEditing(false)}>
                        Batal
                    </button>
                </div>
            </form>
        );
    }

    return (
        <div className="card p-5">
            <div className="flex items-center gap-3">
                <CompanyLogo company={company} className="h-14 w-14" />
                <div>
                    <p className="font-semibold">{company.name}</p>
                    <p className="text-xs text-slate-500">
                        {company.code}
                        {company.erpCode ? ` · ${company.erpCode}` : ''} · {company.areasCount} area · {company.branchesCount} cabang
                    </p>
                </div>
            </div>
            <p className={cx('mt-3 text-sm', company.directorHasAccess ? 'text-emerald-700' : 'text-gold-600')}>{company.directorHasAccess ? 'Direktur PT memakai akun SMART' : 'Direktur PT tanpa akses SMART (tanda tangan basah)'}</p>
            {company.directors.length > 0 ? (
                <div className="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs">
                    <p className="font-semibold text-slate-700">Direksi penandatangan</p>
                    <ol className="mt-1 list-decimal space-y-0.5 pl-4 text-slate-600">
                        {company.directors.map((director) => (
                            <li key={director}>{director}</li>
                        ))}
                    </ol>
                    <p className="mt-1 text-slate-400">Diatur di menu Pengguna (peran Direktur PT, jabatan, dan urutan tanda tangan).</p>
                </div>
            ) : (
                company.directorHasAccess && <p className="mt-1 text-xs font-medium text-rose-600">Belum ada akun Direktur PT; buat di menu Pengguna agar pengajuan yang sampai Direktur Utama tidak tertahan.</p>
            )}
            {!company.logoUrl && <p className="mt-1 text-xs text-amber-600">Logo belum diunggah; kop PDF memakai lingkaran warna.</p>}
            {canEdit && (
                <div className="mt-4 flex gap-2">
                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setEditing(true)}>
                        Ubah
                    </button>
                </div>
            )}
        </div>
    );
}

function AddCompany({ storeUrl }) {
    const [formKey, setFormKey] = useState(0);
    const { processing, submit } = useFormSubmit();
    return (
        <form key={formKey} className="card space-y-3 border-dashed p-5" onSubmit={(event) => submit(event, { url: storeUrl, onSuccess: () => setFormKey(formKey + 1) })}>
            <h3 className="font-semibold">Tambah perusahaan</h3>
            <CompanyFields company={null} />
            <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                Tambah
            </SubmitButton>
        </form>
    );
}

export default function Companies({ companies, canEdit, storeUrl }) {
    return (
        <AppLayout title="Perusahaan" subtitle="Perusahaan grup pengguna SMART; logo dan nama dipakai pada kop PDF, master deviasi mengikuti perusahaan">
            <ReadOnlyNotice show={!canEdit} />
            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {companies.map((company) => (
                    <CompanyCard key={company.id} company={company} canEdit={canEdit} />
                ))}
                {canEdit && <AddCompany storeUrl={storeUrl} />}
            </div>
        </AppLayout>
    );
}
