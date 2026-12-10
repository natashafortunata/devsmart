import { useEffect, useState } from 'react';
import { FilterForm, FormModal, TableCard, submitOnChange } from '../../Components/master';
import { Pagination, ReadOnlyNotice } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { sendAction } from '../../lib/forms';
import { cx } from '../../lib/format';

/** Perusahaan → Area → Cabang saling menyaring: pilih area, maka daftar cabang hanya berisi cabang di area tersebut. */
function ScopeFields({ form }) {
    const { user, companies, areas, branches } = form;
    const [company, setCompany] = useState(user?.company_id ?? '');
    const [area, setArea] = useState(user?.area_id ?? '');
    const [branch, setBranch] = useState(user?.branch_id ?? '');
    const areaOf = (id) => areas.find((item) => item.id === id);
    const branchOf = (id) => branches.find((item) => item.id === id);
    const showArea = (companyId) => !company || company === companyId;
    const showBranch = (item) => (area ? area === item.areaId : showArea(item.companyId));

    const onCompany = (value) => {
        setCompany(value);
        if (area && areaOf(area)?.companyId !== value) {
            setArea('');
        }
        if (branch && branchOf(branch)?.companyId !== value) {
            setBranch('');
        }
    };
    const onArea = (value) => {
        setArea(value);
        if (value) {
            setCompany(areaOf(value)?.companyId ?? '');
        }
        if (branch && branchOf(branch)?.areaId !== value) {
            setBranch('');
        }
    };
    const onBranch = (value) => {
        setBranch(value);
        if (value) {
            setArea(branchOf(value)?.areaId ?? '');
            setCompany(branchOf(value)?.companyId ?? '');
        }
    };

    return (
        <>
            <div>
                <label className="form-label" htmlFor="user-company">
                    Perusahaan
                </label>
                <select id="user-company" name="company_id" className="form-input" value={company} onChange={(event) => onCompany(event.target.value)}>
                    <option value="">Holding / Pusat</option>
                    {companies.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}
                        </option>
                    ))}
                </select>
                <p className="form-hint">Untuk Direktur PT.</p>
            </div>
            <div>
                <label className="form-label" htmlFor="user-area">
                    Area
                </label>
                <select id="user-area" name="area_id" className="form-input" value={area} onChange={(event) => onArea(event.target.value)}>
                    <option value="">-</option>
                    {areas.filter((item) => showArea(item.companyId)).map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}
                        </option>
                    ))}
                </select>
                <p className="form-hint">Untuk Area Manager dan Area Operation Manager. AOM tanpa area mencakup seluruh area perusahaannya.</p>
            </div>
            <div>
                <label className="form-label" htmlFor="user-branch">
                    Cabang
                </label>
                <select id="user-branch" name="branch_id" className="form-input" value={branch} onChange={(event) => onBranch(event.target.value)}>
                    <option value="">-</option>
                    {branches.filter(showBranch).map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.label}
                        </option>
                    ))}
                </select>
                <p className="form-hint">Untuk Teller, Penaksir, dan Kepala Cabang. Daftar cabang mengikuti area yang dipilih.</p>
            </div>
        </>
    );
}

function UserFields({ form }) {
    const { user, roles, secondaryRoles, signatureImage } = form;
    const [preview, setPreview] = useState(null);

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div>
                <label className="form-label" htmlFor="user-name">
                    Nama lengkap
                </label>
                <input id="user-name" name="name" defaultValue={user?.name ?? ''} className="form-input" required />
            </div>
            <div>
                <label className="form-label" htmlFor="user-position">
                    Jabatan (tampil di dokumen)
                </label>
                <input id="user-position" name="position" defaultValue={user?.position ?? ''} className="form-input" />
            </div>
            <div>
                <label className="form-label" htmlFor="user-username">
                    Username
                </label>
                <input id="user-username" name="username" defaultValue={user?.username ?? ''} className="form-input" required />
            </div>
            <div>
                <label className="form-label" htmlFor="user-role">
                    Peran
                </label>
                <select id="user-role" name="role" className="form-input" defaultValue={user?.role ?? roles[0]?.value} required>
                    {roles.map((role) => (
                        <option key={role.value} value={role.value}>
                            {role.label}
                        </option>
                    ))}
                </select>
            </div>
            <div>
                <label className="form-label" htmlFor="user-password">
                    {user ? 'Reset kata sandi (kosongkan jika tidak diubah)' : 'Kata sandi sementara'}
                </label>
                <input id="user-password" type="password" name="password" className="form-input" required={!user} autoComplete="new-password" />
                <p className="form-hint">Kata sandi sementara; pengguna wajib menggantinya saat login berikutnya.</p>
            </div>
            <ScopeFields form={form} />
            <div>
                <label className="form-label" htmlFor="user-signing-order">
                    Urutan tanda tangan Direksi PT
                </label>
                <input id="user-signing-order" type="number" name="signing_order" min="1" max="99" defaultValue={user?.signing_order ?? ''} placeholder="mis. 1" className="form-input" />
                <p className="form-hint">
                    Khusus Direktur PT. Setiap Direktur PT (bukan alternatif) perusahaan ikut menandatangani pengajuan yang sampai Direktur Utama; urutan ini menentukan urutan kolomnya di lembar 1 (1 = paling atas, mis. Direktur Utama).
                </p>
            </div>
            <label className="flex items-center gap-2 self-end pb-3 text-sm">
                <input type="checkbox" name="is_alternate" value="1" defaultChecked={user?.is_alternate ?? false} className="rounded border-slate-300" /> Pejabat alternatif (mis. GM Operasional; Area Operation Manager otomatis alternatif). Direktur PT
                alternatif tidak ikut menandatangani, kecuali lewat delegasi.
            </label>

            {/* Jabatan tambahan: satu orang merangkap dua jabatan, mis. Direktur PT GCDA sekaligus GM Operasional. */}
            <div className="rounded-2xl border border-dashed border-slate-300 p-4 sm:col-span-2">
                <p className="text-sm font-semibold text-slate-800">Jabatan tambahan (opsional)</p>
                <p className="form-hint mt-0.5">Untuk pengguna yang merangkap jabatan. Jabatan tambahan selalu sebagai pejabat alternatif: menyetujui lewat delegasi (menu Delegasi), dan tanda tangannya memakai nama jabatan tambahan ini.</p>
                <div className="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label className="form-label" htmlFor="user-secondary-role">
                            Peran jabatan tambahan
                        </label>
                        <select id="user-secondary-role" name="secondary_role" className="form-input" defaultValue={user?.secondary_role ?? ''}>
                            <option value="">Tidak ada</option>
                            {secondaryRoles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="form-label" htmlFor="user-secondary-position">
                            Nama jabatan tambahan (tampil di dokumen)
                        </label>
                        <input id="user-secondary-position" name="secondary_position" defaultValue={user?.secondary_position ?? ''} placeholder="mis. GM Operasional" className="form-input" />
                    </div>
                </div>
            </div>

            {/* Tanda tangan tersimpan: dipakai saat menyetujui; pengguna juga dapat mengunggahnya sendiri di Pengaturan → Tanda Tangan. */}
            <div className="rounded-2xl border border-dashed border-slate-300 p-4 sm:col-span-2">
                <p className="text-sm font-semibold text-slate-800">Tanda tangan tersimpan</p>
                <p className="form-hint mt-0.5">
                    Dipakai saat pengguna menyetujui pengajuan (bersama kata sandi). Pengguna juga dapat mengunggah atau menggantinya sendiri di Pengaturan → Tanda Tangan. PNG/JPG, maks. 5 MB. Kosongkan bila tidak diubah.
                </p>
                <div className="mt-3 grid items-center gap-3 sm:grid-cols-2">
                    <div className="keep-white flex h-24 items-center justify-center rounded-xl border border-slate-200 bg-white p-2">
                        {preview ? (
                            <img src={preview} className="max-h-full max-w-full" alt="Pratinjau tanda tangan baru" />
                        ) : signatureImage ? (
                            <img src={signatureImage} className="max-h-full max-w-full" alt="Tanda tangan tersimpan" />
                        ) : (
                            <p className="text-xs text-amber-700">Belum ada tanda tangan tersimpan.</p>
                        )}
                    </div>
                    <input
                        type="file"
                        name="signature_file"
                        accept="image/png,image/jpeg"
                        aria-label="Berkas tanda tangan"
                        onChange={(event) => setPreview(event.target.files[0] ? URL.createObjectURL(event.target.files[0]) : null)}
                        className="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700"
                    />
                </div>
            </div>
            {user && (
                <label className="flex items-center gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" name="is_active" value="1" defaultChecked={user.is_active} className="rounded border-slate-300" /> Akun aktif
                </label>
            )}
        </div>
    );
}

/** Formulir tambah/ubah pengguna dimuat saat dialog dibuka agar daftar pengguna tetap ringan. */
function UserDialog({ request, onClose }) {
    const [form, setForm] = useState(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        if (!request) {
            return undefined;
        }
        const controller = new AbortController();
        setForm(null);
        setFailed(false);
        fetch(request.url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(response)))
            .then(setForm)
            .catch((error) => error?.name !== 'AbortError' && setFailed(true));
        return () => controller.abort();
    }, [request]);

    return (
        <FormModal open={request !== null} onClose={onClose} title={request?.title} action={form?.action} method={form?.user ? 'put' : 'post'} maxWidth="sm:max-w-3xl">
            {failed && <p className="text-sm text-rose-600">Formulir gagal dimuat. Tutup lalu coba lagi.</p>}
            {!form && !failed && (
                <p className="flex items-center gap-2 py-8 text-sm text-slate-500">
                    <span className="spinner spinner-sm" /> Memuat formulir…
                </p>
            )}
            {form && <UserFields form={form} />}
        </FormModal>
    );
}

function UserStatus({ user }) {
    return (
        <>
            {user.isLocked ? (
                <span className="badge bg-rose-50 text-rose-700 ring-rose-300">Terkunci</span>
            ) : user.isActive ? (
                <span className="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span>
            ) : (
                <span className="badge bg-slate-100 text-slate-500 ring-slate-300">Nonaktif</span>
            )}
            <p className={cx('mt-1 text-xs', user.hasSignature ? 'text-slate-500' : 'text-amber-700')}>{user.hasSignature ? 'TTD tersimpan' : 'Belum ada TTD'}</p>
        </>
    );
}

export default function Users({ users, roles, filters, canEdit, createUrl }) {
    const [request, setRequest] = useState(null);

    return (
        <AppLayout title="Pengguna" subtitle="Akun, peran, dan cakupan data. Pejabat alternatif hanya menerima pengajuan lewat delegasi.">
            <ReadOnlyNotice show={!canEdit} />
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <FilterForm url="/master/pengguna" className="flex flex-1 gap-2">
                    <input name="q" defaultValue={filters.q} placeholder="Cari nama atau username" aria-label="Cari pengguna" className="form-input max-w-xs" />
                    <select name="role" className="form-input max-w-xs" defaultValue={filters.role} onChange={submitOnChange} aria-label="Peran">
                        <option value="">Semua peran</option>
                        {roles.map((role) => (
                            <option key={role.value} value={role.value}>
                                {role.label}
                            </option>
                        ))}
                    </select>
                </FilterForm>
                {canEdit && (
                    <button type="button" className="btn btn-primary" onClick={() => setRequest({ url: createUrl, title: 'Tambah pengguna' })}>
                        + Tambah pengguna
                    </button>
                )}
            </div>

            <TableCard head={['Nama', 'Peran / jabatan', 'Cakupan', 'Status', '']} empty="Tidak ada pengguna yang cocok." rows={users.data.length}>
                {users.data.map((user) => (
                    <tr key={user.id}>
                        <td>
                            <p className="font-semibold">{user.name}</p>
                            <p className="text-xs text-slate-500">{user.username}</p>
                        </td>
                        <td>
                            {user.role}
                            <p className="text-xs text-slate-500">{user.position}</p>
                            {user.secondary && (
                                <p className="mt-1 text-xs">
                                    <span className="badge bg-brand-50 text-brand-700 ring-brand-200">+ {user.secondary.position}</span> <span className="text-slate-500">alternatif {user.secondary.role}</span>
                                </p>
                            )}
                        </td>
                        <td className="text-xs">{user.scope}</td>
                        <td>
                            <UserStatus user={user} />
                        </td>
                        <td className="space-x-1 text-right whitespace-nowrap">
                            {canEdit && (
                                <>
                                    {user.isLocked && (
                                        <button type="button" className="btn btn-warning btn-sm" onClick={() => sendAction(user.unlockUrl)}>
                                            Buka kunci
                                        </button>
                                    )}
                                    <button type="button" className="btn btn-secondary btn-sm" onClick={() => setRequest({ url: user.editUrl, title: `Ubah ${user.name}` })}>
                                        Ubah
                                    </button>
                                </>
                            )}
                        </td>
                    </tr>
                ))}
            </TableCard>
            <div className="card mt-4 overflow-hidden empty:hidden">
                <Pagination paginator={users} />
            </div>

            <UserDialog request={request} onClose={() => setRequest(null)} />
        </AppLayout>
    );
}
