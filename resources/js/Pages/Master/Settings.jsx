import { usePage } from '@inertiajs/react';
import { SubmitButton } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { useFormSubmit } from '../../lib/forms';

export default function Settings({ idleTimeoutMinutes, minIdleTimeoutMinutes, maxIdleTimeoutMinutes, defaultIdleTimeoutMinutes, graceSeconds }) {
    const { errors } = usePage().props;
    const { processing, submit } = useFormSubmit();

    return (
        <AppLayout title="Pengaturan Sistem" subtitle="Pengaturan yang berlaku untuk seluruh pengguna SMART">
            <div className="max-w-2xl space-y-5">
                <form onSubmit={(event) => submit(event, { url: '/master/pengaturan', method: 'put' })} className="card overflow-hidden">
                    <div className="border-b border-slate-100 px-5 py-4">
                        <h2 className="font-semibold text-slate-900">Batas waktu sesi idle</h2>
                        <p className="text-xs text-slate-500">
                            Pengguna yang tidak beraktivitas (tidak menggerakkan mouse, mengetik, menyentuh layar, atau menggulir) selama durasi ini otomatis keluar dari menu mana pun dan kembali ke halaman login.
                        </p>
                    </div>
                    <div className="space-y-4 p-5">
                        <div>
                            <label htmlFor="idle_timeout_minutes" className="form-label">
                                Durasi idle sebelum keluar otomatis
                            </label>
                            <div className="mt-1 flex items-center gap-2">
                                <input
                                    id="idle_timeout_minutes"
                                    name="idle_timeout_minutes"
                                    type="number"
                                    inputMode="numeric"
                                    min={minIdleTimeoutMinutes}
                                    max={maxIdleTimeoutMinutes}
                                    step="1"
                                    defaultValue={idleTimeoutMinutes}
                                    className="form-input w-28"
                                    required
                                />
                                <span className="text-sm text-slate-600">menit</span>
                            </div>
                            {errors.idle_timeout_minutes && <p className="form-error">{errors.idle_timeout_minutes}</p>}
                            <p className="form-hint">
                                Antara {minIdleTimeoutMinutes} dan {maxIdleTimeoutMinutes} menit (batas atas mengikuti umur sesi server). Bawaan {defaultIdleTimeoutMinutes} menit.
                            </p>
                        </div>
                        <ul className="list-disc space-y-1 pl-5 text-xs text-slate-500">
                            <li>
                                Peringatan dengan hitung mundur muncul sebelum waktu habis; pengguna cukup menggerakkan mouse atau menekan <span className="font-semibold">Tetap masuk</span> untuk melanjutkan.
                            </li>
                            <li>Aktivitas di salah satu tab SMART menjaga semua tab yang terbuka di browser yang sama.</li>
                            <li>Bila browser tertidur (mis. laptop ditutup), server tetap mengeluarkan pengguna pada permintaan berikutnya (kelonggaran {graceSeconds} detik).</li>
                            <li>Isian formulir yang belum disimpan akan hilang saat keluar otomatis.</li>
                            <li>Keluar otomatis tercatat di Log Audit sebagai LOGOUT.</li>
                        </ul>
                    </div>
                    <div className="flex justify-end border-t border-slate-100 bg-slate-50 px-5 py-3">
                        <SubmitButton processing={processing} className="btn btn-primary btn-sm">
                            Simpan pengaturan
                        </SubmitButton>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
