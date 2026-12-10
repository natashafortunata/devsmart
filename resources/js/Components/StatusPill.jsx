/** Lencana Aktif/Nonaktif untuk data master. */
export default function StatusPill({ active }) {
    return active ? <span className="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span> : <span className="badge bg-slate-100 text-slate-500 ring-slate-300">Nonaktif</span>;
}
