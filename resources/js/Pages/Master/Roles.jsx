import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DeleteButton } from '../../Components/master';
import { SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';
import { cx } from '../../lib/format';

const TABS = [
    ['peran', 'Daftar peran'],
    ['jabatan', 'Jabatan wewenang'],
    ['akses', 'Hak akses menu'],
    ['ringkasan', 'Ringkasan per peran'],
];
const LEVEL_LABELS = { none: 'Tidak ada', view: 'Lihat', edit: 'Ubah' };

function InlineErrors({ show }) {
    const { errors } = usePage().props;
    if (!show) {
        return null;
    }
    return ['name', 'base_role'].map((key) => errors[key] && <p key={key} className="form-error sm:col-span-2">{errors[key]}</p>);
}

function SmallForm({ url, method = 'post', className, children, onDone }) {
    const { processing, submit } = useFormSubmit();
    return (
        <form className={className} onSubmit={(event) => submit(event, { url, method, onSuccess: onDone })}>
            {children}
            <div className="flex gap-2 sm:col-span-2">
                <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                    Simpan
                </SubmitButton>
                <button type="button" className="btn btn-secondary btn-sm" onClick={onDone}>
                    Batal
                </button>
            </div>
        </form>
    );
}

function BaseRoleSelect({ baseRoles, defaultValue, id, withEmpty }) {
    return (
        <select id={id} name="base_role" required className="form-input" defaultValue={defaultValue ?? ''}>
            {withEmpty && <option value="">Pilih peran dasar</option>}
            {baseRoles.map((role) => (
                <option key={role.value} value={role.value}>
                    {role.label}
                </option>
            ))}
        </select>
    );
}

function RoleList({ roleDefinitions, baseRoles, storeRoleUrl }) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState(null);

    return (
        <div className="card overflow-hidden">
            <div className="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 className="font-semibold text-slate-900">Daftar peran</h2>
                    <p className="text-xs text-slate-500">
                        Nama peran dapat diubah dan langsung berlaku di seluruh aplikasi. Peran baru mengikuti satu <span className="font-semibold">peran dasar</span>: transaksi (membuat, mengajukan, menyetujui) dan cakupan datanya sama dengan peran
                        dasar, sedangkan nama dan hak akses menunya diatur sendiri.
                    </p>
                </div>
                <button type="button" className="btn btn-primary btn-sm shrink-0" onClick={() => setAdding(!adding)}>
                    + Peran
                </button>
            </div>

            {adding && (
                <SmallForm url={storeRoleUrl} className="grid gap-3 border-b border-slate-100 bg-slate-50 p-5 sm:grid-cols-2" onDone={() => setAdding(false)}>
                    <input type="hidden" name="_role_form" value="create" />
                    <div>
                        <label className="form-label" htmlFor="new_role_name">
                            Nama peran<span className="text-rose-500">*</span>
                        </label>
                        <input id="new_role_name" name="name" maxLength={100} required placeholder="mis. Supervisor Cabang" className="form-input" />
                    </div>
                    <div>
                        <label className="form-label" htmlFor="new_role_base">
                            Peran dasar<span className="text-rose-500">*</span>
                        </label>
                        <BaseRoleSelect id="new_role_base" baseRoles={baseRoles} withEmpty />
                        <p className="form-hint">Hak akses menu awal disalin dari peran dasar.</p>
                    </div>
                    <InlineErrors show />
                </SmallForm>
            )}

            <div className="divide-y divide-slate-100">
                {roleDefinitions.map((definition) => (
                    <div key={definition.id} className="px-5 py-4">
                        {editing === definition.id ? (
                            <SmallForm url={definition.updateUrl} method="put" className="grid gap-3 sm:grid-cols-2" onDone={() => setEditing(null)}>
                                <input type="hidden" name="_role_form" value={`edit-${definition.id}`} />
                                <div>
                                    <label className="form-label" htmlFor={`role_name_${definition.id}`}>
                                        Nama peran<span className="text-rose-500">*</span>
                                    </label>
                                    <input id={`role_name_${definition.id}`} name="name" defaultValue={definition.name} maxLength={100} required className="form-input" />
                                </div>
                                {definition.isSystem ? (
                                    <p className="form-hint self-end pb-2">Peran bawaan: hanya nama yang dapat diubah. Nama baru tampil di menu, Master Pengguna, notifikasi, dan dokumen pengajuan.</p>
                                ) : (
                                    <div>
                                        <label className="form-label" htmlFor={`role_base_${definition.id}`}>
                                            Peran dasar<span className="text-rose-500">*</span>
                                        </label>
                                        <BaseRoleSelect id={`role_base_${definition.id}`} baseRoles={baseRoles} defaultValue={definition.baseRole} />
                                        <p className="form-hint">Mengganti peran dasar ikut mengubah transaksi dan cakupan data {definition.userCount} pengguna peran ini.</p>
                                    </div>
                                )}
                                <InlineErrors show />
                            </SmallForm>
                        ) : (
                            <div className="flex items-start justify-between gap-4">
                                <div className="min-w-0">
                                    <p className="font-semibold text-slate-900">
                                        {definition.name}
                                        <span className={cx('ml-1 rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide uppercase', definition.isSystem ? 'bg-slate-100 text-slate-500' : 'bg-gold-100 text-gold-600')}>
                                            {definition.isSystem ? 'Bawaan' : 'Tambahan'}
                                        </span>
                                    </p>
                                    <p className="text-xs text-slate-500">{definition.detail}</p>
                                </div>
                                <div className="flex shrink-0 gap-1">
                                    <button type="button" className="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" onClick={() => setEditing(definition.id)}>
                                        Ubah
                                    </button>
                                    {!definition.isSystem && definition.userCount === 0 && (
                                        <DeleteButton url={definition.destroyUrl} confirm={`Hapus peran ${definition.name}?`} className="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" />
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </div>
    );
}

function PositionFields({ position, approverRoles }) {
    return (
        <>
            <div className="grid gap-3 sm:grid-cols-[1fr_140px]">
                <div>
                    <label className="form-label" htmlFor={`position_name_${position?.id ?? 'new'}`}>
                        Nama jabatan
                    </label>
                    <input id={`position_name_${position?.id ?? 'new'}`} name="name" defaultValue={position?.name ?? ''} className="form-input" placeholder="mis. Area Manager" required />
                </div>
                <div>
                    <label className="form-label" htmlFor={`position_rank_${position?.id ?? 'new'}`}>
                        Urutan wewenang
                    </label>
                    <input id={`position_rank_${position?.id ?? 'new'}`} type="number" min="0" max="20" name="rank" defaultValue={position?.rank ?? 1} className="form-input" required />
                </div>
            </div>
            <div>
                <span className="form-label">Penyetuju pada jabatan ini</span>
                <div className="flex flex-wrap gap-3">
                    {approverRoles.map((role) => (
                        <label key={role.value} className="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <input type="checkbox" name="roles[]" value={role.value} defaultChecked={position?.roles.includes(role.value) ?? false} className="rounded border-slate-300 text-brand-600" /> {role.label}
                        </label>
                    ))}
                </div>
                <p className="form-hint">Kosongkan untuk jabatan normal (urutan 0). Dua penyetuju pada satu jabatan menyetujui sesuai urutan rute (Direktur Utama &amp; Direktur Keuangan bersamaan).</p>
            </div>
        </>
    );
}

function DirectorRow({ directors }) {
    return (
        <div className="flex items-start gap-3 bg-gold-50/60 px-5 py-4">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-600" title="Otomatis">
                <svg className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2Zm10-10V7a4 4 0 0 0-8 0v4h8Z" />
                </svg>
            </span>
            <div>
                <p className="font-semibold">
                    Direktur PT <span className="ml-1 rounded-full bg-gold-100 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-gold-600 uppercase">Otomatis</span>
                </p>
                <p className="text-xs text-slate-600">Menyetujui setelah Area Manager hanya jika rute sampai level Direktur Utama, oleh Direktur perusahaan pengajuan. Tidak perlu dibuat sebagai jabatan dan tidak dipilih di master deviasi.</p>
                <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                    {directors.digital && (
                        <>
                            <p className="text-emerald-700">
                                <span className="font-semibold">Akun SMART &amp; tanda tangan digital:</span> {directors.digital}
                            </p>
                            {directors.withoutAccount && (
                                <p className="w-full font-medium text-rose-600">Belum ada akun Direktur PT: {directors.withoutAccount}. Buat di menu Pengguna agar pengajuan yang sampai Direktur Utama tidak tertahan.</p>
                            )}
                        </>
                    )}
                    {directors.wet ? (
                        <p className="text-amber-700">
                            <span className="font-semibold">Tanpa akses SMART, tanda tangan basah di lembar 1:</span> {directors.wet}
                        </p>
                    ) : (
                        <p className="text-slate-500">Semua Direktur PT memakai akun SMART; tidak ada tanda tangan basah.</p>
                    )}
                </div>
                <p className="mt-1 text-[11px] text-slate-400">Diatur per perusahaan di Master Perusahaan.</p>
            </div>
        </div>
    );
}

function Positions({ positions, approverRoles, directors, storePositionUrl }) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState(null);

    return (
        <div className="card overflow-hidden">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 className="font-semibold text-slate-900">Jabatan wewenang</h2>
                    <p className="text-xs text-slate-500">Urutan 0 = batas normal (Kepala Cabang). Approval berjenjang mulai Area Manager sampai jabatan tertinggi; Direktur PT otomatis ikut bila sampai Direktur Utama.</p>
                </div>
                <button type="button" className="btn btn-primary btn-sm" onClick={() => setAdding(!adding)}>
                    + Jabatan
                </button>
            </div>

            {adding && (
                <SmallForm url={storePositionUrl} className="space-y-3 border-b border-slate-100 bg-slate-50 p-5" onDone={() => setAdding(false)}>
                    <PositionFields position={null} approverRoles={approverRoles} />
                </SmallForm>
            )}

            <div className="divide-y divide-slate-100">
                {positions.map((position, index) => (
                    <div key={position.id}>
                        <div className="px-5 py-4">
                            {editing === position.id ? (
                                <SmallForm url={position.updateUrl} method="put" className="space-y-3" onDone={() => setEditing(null)}>
                                    <PositionFields position={position} approverRoles={approverRoles} />
                                    <label className="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_active" value="1" defaultChecked={position.isActive} className="rounded border-slate-300" /> Aktif (dapat dipilih di master deviasi)
                                    </label>
                                </SmallForm>
                            ) : (
                                <div className="flex items-start justify-between gap-4">
                                    <div className="flex items-start gap-3">
                                        <span className={cx('flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold', position.isNormal ? 'bg-emerald-100 text-emerald-700' : 'bg-brand-100 text-brand-700')}>{position.rank}</span>
                                        <div>
                                            <p className={cx('font-semibold', !position.isActive && 'text-slate-400 line-through')}>{position.name}</p>
                                            <p className="text-xs text-slate-500">
                                                {position.summary} · dipakai {position.usage} baris master
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex gap-1">
                                        <button type="button" className="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" onClick={() => setEditing(position.id)}>
                                            Ubah
                                        </button>
                                        {position.usage === 0 && <DeleteButton url={position.destroyUrl} confirm="Hapus jabatan ini?" className="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" />}
                                    </div>
                                </div>
                            )}
                        </div>
                        {position.rank === 1 && (positions[index + 1]?.rank ?? 99) !== 1 && <DirectorRow directors={directors} />}
                    </div>
                ))}
            </div>
        </div>
    );
}

function Permissions({ roles, menus, adminLabel, permissionsUrl }) {
    const [access, setAccess] = useState(() => Object.fromEntries(roles.map((role) => [role.code, { ...role.access }])));
    const { processing, submit } = useFormSubmit();
    const setLevel = (code, menu, level) => setAccess((current) => ({ ...current, [code]: { ...current[code], [menu]: level } }));

    return (
        <form onSubmit={(event) => submit(event, { url: permissionsUrl, method: 'put' })} className="card overflow-hidden">
            <div className="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 className="font-semibold text-slate-900">Hak akses menu per peran</h2>
                    <p className="text-xs text-slate-500">
                        Mengatur menu yang dapat dilihat dan diubah. Transaksi (membuat, mengajukan, menyetujui, tanda tangan) tetap mengikuti peran. Sel bergembok adalah akses minimum untuk transaksi peran tersebut. Admin selalu memiliki semua akses.
                    </p>
                </div>
                <SubmitButton processing={processing} className="btn btn-primary btn-sm shrink-0">
                    Simpan hak akses
                </SubmitButton>
            </div>
            <div className="overflow-x-auto">
                <table className="table-base">
                    <thead>
                        <tr>
                            <th className="sticky left-0 z-10 bg-slate-50">Peran</th>
                            {menus.map((menu) => (
                                <th key={menu.key} className="text-center whitespace-nowrap">
                                    <span className="block text-[10px] font-normal text-slate-400 normal-case">{menu.group}</span>
                                    {menu.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        <tr className="bg-slate-50/60">
                            <td className="sticky left-0 z-10 bg-slate-50 font-semibold whitespace-nowrap">{adminLabel}</td>
                            {menus.map((menu) => (
                                <td key={menu.key} className="text-center text-xs font-semibold text-emerald-700">
                                    {menu.canEdit ? 'Ubah' : 'Lihat'}
                                </td>
                            ))}
                        </tr>
                        {roles.map((role) => (
                            <tr key={role.code}>
                                <td className="sticky left-0 z-10 bg-white font-medium whitespace-nowrap">
                                    {role.name}
                                    {!role.isSystem && <span className="block text-[11px] font-normal text-slate-500">mengikuti {role.baseLabel}</span>}
                                </td>
                                {menus.map((menu) => {
                                    const current = access[role.code][menu.key];
                                    const minimum = role.required[menu.key] ?? 'none';
                                    return (
                                        <td key={menu.key} className="px-2 text-center">
                                            <select
                                                name={`access[${role.code}][${menu.key}]`}
                                                value={current}
                                                onChange={(event) => setLevel(role.code, menu.key, event.target.value)}
                                                aria-label={`${role.name} · ${menu.label}`}
                                                title={minimum !== 'none' ? `Minimal ${LEVEL_LABELS[minimum]} untuk transaksi peran ini` : ''}
                                                className={cx(
                                                    'rounded-lg border px-1.5 py-1 text-xs',
                                                    current === 'edit' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : current === 'view' ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-slate-200 text-slate-400',
                                                )}
                                            >
                                                {minimum === 'none' && <option value="none">Tidak ada</option>}
                                                <option value="view">Lihat{minimum === 'view' ? ' 🔒' : ''}</option>
                                                {menu.canEdit && <option value="edit">Ubah</option>}
                                            </select>
                                        </td>
                                    );
                                })}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </form>
    );
}

function Summary({ roles, menus }) {
    return (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {roles.map((role) => {
                const granted = menus.filter((menu) => role.access[menu.key] !== 'none');
                return (
                    <div key={role.code} className="card p-5">
                        <div className="flex items-center justify-between">
                            <h3 className="font-semibold">{role.name}</h3>
                            <span className="text-xs text-slate-500">{granted.length} menu</span>
                        </div>
                        <p className="mt-1 text-xs text-slate-500">
                            {!role.isSystem && `Mengikuti ${role.baseLabel}. `}
                            {role.behavior}
                        </p>
                        <ul className="mt-3 flex flex-wrap gap-1.5">
                            {granted.length === 0 && <li className="text-xs text-slate-400">Hanya Dashboard</li>}
                            {granted.map((menu) => (
                                <li key={menu.key} className={cx('rounded-md px-2 py-0.5 text-xs font-medium', role.access[menu.key] === 'edit' ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand-700')}>
                                    {menu.label} · {LEVEL_LABELS[role.access[menu.key]]}
                                </li>
                            ))}
                        </ul>
                    </div>
                );
            })}
        </div>
    );
}

export default function Roles(props) {
    const [tab, setTab] = useState(() => new URLSearchParams(window.location.search).get('tab') || 'peran');
    const choose = (key) => {
        setTab(key);
        window.history.replaceState(window.history.state, '', `?tab=${key}`);
    };

    return (
        <AppLayout title="Master Peranan" subtitle="Daftar peran, jabatan wewenang, hak akses menu per peran, dan ringkasan akses">
            <div className="space-y-5">
                <div className="grid grid-cols-2 gap-1 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200 sm:flex">
                    {TABS.map(([key, label]) => (
                        <button key={key} type="button" onClick={() => choose(key)} className={cx('rounded-xl px-3 py-2 text-sm font-semibold sm:flex-1', tab === key ? 'bg-brand-600 text-white shadow' : 'text-slate-600 hover:bg-slate-50')}>
                            {label}
                        </button>
                    ))}
                </div>
                {tab === 'peran' && <RoleList {...props} />}
                {tab === 'jabatan' && <Positions {...props} />}
                {tab === 'akses' && <Permissions key={JSON.stringify(props.roles.map((role) => role.access))} {...props} />}
                {tab === 'ringkasan' && <Summary {...props} />}
            </div>
        </AppLayout>
    );
}
