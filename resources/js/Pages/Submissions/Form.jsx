import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { RupiahInput } from '../../Components/ui';
import AppLayout from '../../Layouts/AppLayout';
import { csrfHeaders, cx, digitsOnly, formatNumber, formatPercent, formatRupiah } from '../../lib/format';

let nextKey = 0;
const withKey = (item) => ({ ...item, key: nextKey++ });

/**
 * Pilihan barang Handphone/Laptop dari Master HPS: merk, lalu type, lalu spesifikasi (berikut harganya).
 * Menggantikan isian nama/uraian, karatase, dan berat untuk kategori HPS.
 */
function HpsPicker({ item, index, options, label, required, onChange }) {
    const brands = [...new Set(options.map((price) => price.brand))];
    const names = [...new Set(options.filter((price) => price.brand === item.hps_brand).map((price) => price.name))];
    const specs = options.filter((price) => price.brand === item.hps_brand && price.name === item.hps_name);

    if (options.length === 0) {
        return <p className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 sm:col-span-7">Belum ada data HPS {label} yang berlaku untuk PT ini. Hubungi Admin untuk upload Master HPS {label}.</p>;
    }

    return (
        <>
            <div className="sm:col-span-7">
                <label className="form-label" htmlFor={`collateral_hps_brand_${index}`}>
                    Merk {required}
                </label>
                <select id={`collateral_hps_brand_${index}`} value={item.hps_brand} onChange={(event) => onChange('hps_brand', event.target.value)} className="form-input" required>
                    <option value="">Pilih merk ({label})</option>
                    {brands.map((brand) => (
                        <option key={brand} value={brand}>
                            {brand}
                        </option>
                    ))}
                </select>
            </div>
            <div className="sm:col-span-4">
                <label className="form-label" htmlFor={`collateral_hps_name_${index}`}>
                    Type {required}
                </label>
                <select id={`collateral_hps_name_${index}`} value={item.hps_name} onChange={(event) => onChange('hps_name', event.target.value)} className="form-input" disabled={!item.hps_brand} required>
                    <option value="">{item.hps_brand ? 'Pilih type' : 'Pilih merk dulu'}</option>
                    {names.map((name) => (
                        <option key={name} value={name}>
                            {name}
                        </option>
                    ))}
                </select>
            </div>
            <div className="sm:col-span-4">
                <label className="form-label" htmlFor={`collateral_hps_price_${index}`}>
                    Spesifikasi (harga HPS) {required}
                </label>
                <select id={`collateral_hps_price_${index}`} value={item.market_price_id} onChange={(event) => onChange('market_price_id', event.target.value)} className="form-input" disabled={!item.hps_name} required>
                    <option value="">{item.hps_name ? 'Pilih spesifikasi' : 'Pilih type dulu'}</option>
                    {specs.map((price) => (
                        <option key={price.id} value={price.id}>
                            {price.spec} · {formatRupiah(price.price)}
                            {price.scope !== 'ALL' ? ` (khusus ${price.scope})` : ''}
                        </option>
                    ))}
                </select>
            </div>
        </>
    );
}

/**
 * Form pengajuan (buat dan ubah): taksiran dihitung langsung dari karat, STLE, dan berat bersih; deviasi dievaluasi
 * langsung dari Master Pinjaman, Master Sewa, Master LTV, dan Master Biaya Administrasi.
 */
export default function SubmissionForm(props) {
    const { isEdit, action, cancelUrl, evaluateUrl, initial, branches, showBranch, products, categories, units, deviationChecklist, transactionTypes, stleByBranch, maxKarat, preciousMetalKarat, oneObligorLimit, today, hpsPrices = [], branchCompanies = {} } = props;
    const { errors } = usePage().props;

    const preciousMetalIds = useMemo(() => categories.filter((category) => category.isPreciousMetal).map((category) => category.id), [categories]);
    const isPreciousMetal = (item) => preciousMetalIds.includes(String(item.collateral_category_id));
    // Rentang karatase per kategori (Master Kategori): LM tetap 24; perhiasan non produk Hartadinata 16-23 karat 16-24, di bawah 16 karat 6-16; lainnya 1-24.
    const karatRange = (item) => categories.find((category) => category.id === String(item.collateral_category_id))?.karatRange ?? [1, maxKarat];
    // Karat maksimal selalu bawaan (24) dan tidak dapat diubah; karatase di luar rentang kategori baru dikosongkan.
    const applyCategoryKarat = (item) => {
        if (isPreciousMetal(item)) {
            return { ...item, karat: preciousMetalKarat, max_karat: maxKarat };
        }
        const [from, to] = karatRange(item);
        const karat = Number(item.karat);
        return { ...item, max_karat: maxKarat, karat: item.karat !== '' && (karat < from || karat > to) ? '' : item.karat };
    };
    // Kategori HPS (Handphone/Laptop): barang dipilih dari Master HPS (merk, type, spesifikasi); tanpa uraian, karatase, dan berat.
    const hpsTypeOf = (item) => categories.find((category) => category.id === String(item.collateral_category_id))?.hpsType ?? null;
    const priceById = useMemo(() => Object.fromEntries(hpsPrices.map((price) => [price.id, price])), [hpsPrices]);
    const withHpsSelection = (item) => {
        const price = priceById[String(item.market_price_id ?? '')];
        return { ...item, hps_brand: price?.brand ?? item.hps_brand ?? '', hps_name: price?.name ?? item.hps_name ?? '' };
    };
    const blankCollateral = () => ({ collateral_category_id: '', market_price_id: '', hps_brand: '', hps_name: '', description: '', quantity: 1, unit: 'pcs', karat: '', max_karat: maxKarat, gross_weight: '', net_weight: '' });

    const [data, setData] = useState(() => ({ ...initial }));
    const [collaterals, setCollaterals] = useState(() => (initial.collaterals.length ? initial.collaterals : [blankCollateral()]).map((item) => withKey(withHpsSelection(applyCategoryKarat({ ...blankCollateral(), ...item })))));
    const [activeLoans, setActiveLoans] = useState(() => initial.active_loans.map((loan) => withKey({ disbursed_on: '', sbg_number: '', amount: '', ...loan, amount: digitsOnly(loan.amount) })));
    const [evaluation, setEvaluation] = useState(null);
    const [loading, setLoading] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [deviationOpen, setDeviationOpen] = useState(false);
    const deviationBox = useRef(null);
    const formRef = useRef(null);

    const set = (key, value) => setData((current) => ({ ...current, [key]: value }));
    // Produk menentukan dasar taksiran (seperti STLE): produk bertanda HPS (Gadai Elektronik) memakai Master HPS, produk lain memakai STLE.
    // null = produk belum dipilih (semua kategori tampil).
    const productUsesHps = (productId) => products.find((product) => product.id === String(productId))?.usesHps ?? null;
    const usesHps = productUsesHps(data.product_id);
    const categoryOptions = categories.filter((category) => usesHps === null || Boolean(category.hpsType) === usesHps);
    // Ganti produk ke dasar taksiran lain: barang yang kategorinya tidak sesuai dikosongkan.
    const changeProduct = (productId) => {
        const mode = productUsesHps(productId);
        set('product_id', productId);
        if (mode !== null) {
            setCollaterals((items) => items.map((item) => (item.collateral_category_id !== '' && Boolean(hpsTypeOf(item)) !== mode ? { ...blankCollateral(), key: item.key } : item)));
        }
    };
    const isSelected = (type) => data.deviation_types.includes(type);
    const deviationLabels = Object.fromEntries(deviationChecklist.map((type) => [type.value, type.label]));

    // STLE normal perusahaan cabang terpilih (Master STLE).
    const stle = Number(stleByBranch?.[data.branch_id] ?? Object.values(stleByBranch ?? {})[0] ?? 0) || null;

    // HPS yang berlaku untuk PT cabang terpilih: NAMA PT "ALL" atau kode PT tersebut.
    const companyCode = branchCompanies?.[data.branch_id] ?? Object.values(branchCompanies ?? {})[0];
    const hpsOptions = (type) => hpsPrices.filter((price) => price.type === type && (price.scope === 'ALL' || price.scope === companyCode));
    const hpsLabel = (type) => (type === 'laptop' ? 'Laptop' : 'Handphone');

    /** Taksiran = (karat / karat maksimal) x STLE x berat bersih; barang HPS: harga HPS x jumlah. */
    const appraisal = (item) => {
        if (hpsTypeOf(item)) {
            const price = priceById[String(item.market_price_id)];
            return price ? Math.round(price.price * (Number(item.quantity) || 0) * 100) / 100 : null;
        }
        const karat = Number(item.karat);
        const max = Number(item.max_karat) || maxKarat;
        const weight = Number(item.net_weight);
        if (!stle || !karat || !weight) {
            return null;
        }
        return Math.round((karat / max) * stle * weight * 100) / 100;
    };
    const appraisalFormula = (item) => {
        if (hpsTypeOf(item)) {
            const price = priceById[String(item.market_price_id)];
            return price ? `HPS ${formatRupiah(price.price)} × ${item.quantity || '?'} ${item.unit || 'pcs'}` : 'Pilih merk, type, dan spesifikasi dari HPS';
        }
        return `${item.karat || '?'}/${Number(item.max_karat) || maxKarat} × ${stle ? formatRupiah(stle) : 'STLE'} × ${item.net_weight || '?'} gr`;
    };
    const totalAppraisal = Math.round(collaterals.reduce((sum, item) => sum + (appraisal(item) || 0), 0) * 100) / 100;
    const totalActiveLoans = activeLoans.reduce((sum, loan) => sum + (Number(loan.amount) || 0), 0);
    const isOneObligor = oneObligorLimit > 0 && totalActiveLoans > oneObligorLimit;

    // LTV dasar Maksimal Pembiayaan: LTV yang diajukan bila Deviasi LTV dicentang dan diisi, selain itu default LTV.
    const ltvRequested = Number(data.ltv_requested);
    const financingLtvIsDefault = !(isSelected('ltv') && ltvRequested > 0);
    const financingLtv = !financingLtvIsDefault ? ltvRequested : Number(evaluation?.normals?.ltv) || null;
    const maxFinancing = totalAppraisal && financingLtv ? Math.round((totalAppraisal * financingLtv) / 100) : null;

    /** Perbedaan antara centangan pengaju dan hasil evaluasi master (sama dengan pemeriksaan saat simpan). */
    const selectionProblems = (() => {
        if (data.deviation_types.length === 0) {
            return ['Pilih minimal satu jenis deviasi yang diajukan.'];
        }
        if (!evaluation || evaluation.errors.length > 0) {
            return [];
        }
        const detected = Object.keys(evaluation.deviations);
        const problems = [];
        Object.entries(deviationLabels).forEach(([type, label]) => {
            if (isSelected(type) && !detected.includes(type)) {
                problems.push(`Deviasi ${label} dicentang, tetapi nilai yang diajukan masih dalam batas normal.`);
            } else if (detected.includes(type) && !isSelected(type)) {
                problems.push(`Nilai yang diajukan melewati batas normal ${label}. Centang ${label} pada jenis deviasi.`);
            }
        });
        return problems;
    })();

    // Evaluasi deviasi ke server setiap kali nilai yang memengaruhinya berubah (ditunda 350 ms).
    const evaluationInput = JSON.stringify({
        branch_id: data.branch_id,
        product_id: data.product_id,
        disbursement: data.disbursement,
        ltv_requested: isSelected('ltv') ? data.ltv_requested : '',
        rate_requested: isSelected('rate') ? data.rate_requested : '',
        admin_fee_requested: isSelected('admin') ? data.admin_fee_requested : '',
        categories: collaterals.map((item) => item.collateral_category_id).filter(Boolean),
        active_loans_total: isSelected('one_obligor') && totalActiveLoans > 0 ? String(totalActiveLoans) : '',
    });

    useEffect(() => {
        const input = JSON.parse(evaluationInput);
        const controller = new AbortController();
        const timer = setTimeout(async () => {
            const payload = new URLSearchParams();
            ['branch_id', 'product_id', 'disbursement', 'ltv_requested', 'rate_requested', 'admin_fee_requested', 'active_loans_total'].forEach((key) => {
                if (input[key] !== '' && input[key] !== null && input[key] !== undefined) {
                    payload.append(key, input[key]);
                }
            });
            input.categories.forEach((id) => payload.append('collateral_category_ids[]', id));
            setLoading(true);
            try {
                const response = await fetch(evaluateUrl, { method: 'POST', headers: { ...csrfHeaders(), Accept: 'application/json' }, body: payload, signal: controller.signal });
                setEvaluation(response.ok ? await response.json() : null);
            } catch {
                // Dibatalkan karena nilai berubah lagi, atau koneksi terputus: evaluasi berikutnya mencoba lagi.
            } finally {
                setLoading(false);
            }
        }, 350);
        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [evaluationInput, evaluateUrl]);

    useEffect(() => {
        if (!deviationOpen) {
            return undefined;
        }
        const onClick = (event) => deviationBox.current && !deviationBox.current.contains(event.target) && setDeviationOpen(false);
        document.addEventListener('mousedown', onClick);
        return () => document.removeEventListener('mousedown', onClick);
    }, [deviationOpen]);

    // Berat kotor tidak boleh lebih kecil dari berat bersih: browser menahan simpan draf dan menandai isian berat kotor.
    const grossBelowNet = (item) => item.gross_weight !== '' && item.net_weight !== '' && Number(item.gross_weight) < Number(item.net_weight);
    useEffect(() => {
        collaterals.forEach((item, index) => formRef.current?.querySelector(`#collateral_gross_${index}`)?.setCustomValidity(grossBelowNet(item) ? 'Berat kotor tidak boleh lebih kecil dari berat bersih.' : ''));
    }, [collaterals]);

    const focusLast = (selector) => setTimeout(() => [...(formRef.current?.querySelectorAll(selector) ?? [])].pop()?.focus(), 0);

    const updateCollateral = (index, key, value) =>
        setCollaterals((items) =>
            items.map((item, position) => {
                if (position !== index) {
                    return item;
                }
                const next = { ...item, [key]: value };
                if (key === 'collateral_category_id') {
                    return applyCategoryKarat(hpsTypeOf(next) === hpsTypeOf(item) ? next : { ...next, market_price_id: '', hps_brand: '', hps_name: '' });
                }
                // Pilihan HPS bertingkat: ganti merk mengosongkan type dan spesifikasi; ganti type mengosongkan spesifikasi.
                if (key === 'hps_brand') {
                    return { ...next, hps_name: '', market_price_id: '' };
                }
                if (key === 'hps_name') {
                    return { ...next, market_price_id: '' };
                }
                return next;
            }),
        );
    const updateLoan = (index, key, value) => setActiveLoans((loans) => loans.map((loan, position) => (position === index ? { ...loan, [key]: value } : loan)));
    const toggleDeviation = (type) => set('deviation_types', isSelected(type) ? data.deviation_types.filter((item) => item !== type) : [...data.deviation_types, type]);

    const errorsWithPrefix = (prefix) => [...new Set(Object.entries(errors ?? {}).filter(([key]) => key === prefix || key.startsWith(`${prefix}.`)).map(([, message]) => message))];

    const submit = (event) => {
        event.preventDefault();
        const payload = {
            ...data,
            branch_id: isEdit ? undefined : data.branch_id,
            ltv_requested: isSelected('ltv') ? data.ltv_requested : null,
            rate_requested: isSelected('rate') ? data.rate_requested : null,
            admin_fee_requested: isSelected('admin') ? data.admin_fee_requested : null,
            // Barang HPS hanya mengirim pilihan HPS, jumlah, dan satuan; barang emas mengirim uraian, karatase, dan berat.
            collaterals: collaterals.map(({ key, hps_brand, hps_name, market_price_id, ...item }) =>
                hpsTypeOf(item)
                    ? { collateral_category_id: item.collateral_category_id, market_price_id, quantity: item.quantity, unit: item.unit }
                    : { collateral_category_id: item.collateral_category_id, description: item.description, quantity: item.quantity, unit: item.unit, karat: item.karat, max_karat: item.max_karat, gross_weight: item.gross_weight, net_weight: item.net_weight },
            ),
            active_loans: isSelected('one_obligor') ? activeLoans.map(({ key, ...loan }) => loan) : undefined,
        };
        const options = { preserveScroll: true, preserveState: 'errors', onStart: () => setProcessing(true), onFinish: () => setProcessing(false) };
        if (isEdit) {
            router.put(action, payload, options);
        } else {
            router.post(action, payload, options);
        }
    };

    const collateralErrors = errorsWithPrefix('collaterals');
    const activeLoanErrors = errorsWithPrefix('active_loans');
    const deviationErrors = errorsWithPrefix('deviation_types');
    const required = <span className="text-rose-500">*</span>;
    // Minimal satu butir alasan wajib diisi; bila semua butir kosong, browser menahan simpan draf dan menandai butir pertama.
    const hasReason = data.reasons.some((reason) => (reason ?? '').trim() !== '');
    const readOnlyClass = (item) => (isPreciousMetal(item) ? 'bg-slate-50 text-slate-500' : '');

    return (
        <AppLayout title={isEdit ? 'Ubah pengajuan' : 'Buat pengajuan deviasi'} subtitle={usesHps ? 'Gadai elektronik: taksiran dihitung sistem dari harga HPS (Master HPS) × jumlah; nilai lain diinput sesuai formulir gadai' : 'Taksiran dihitung sistem dari karat, STLE (Master STLE), dan berat bersih; nilai lain diinput sesuai formulir gadai'}>
            <form ref={formRef} onSubmit={submit}>
                <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <div className="space-y-6 xl:col-span-2">
                        {/* 1. Data nasabah */}
                        <section className="card p-5 sm:p-6">
                            <h2 className="text-base font-semibold text-slate-900">1. Data nasabah</h2>
                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                {showBranch && (
                                    <div className="sm:col-span-2">
                                        <label className="form-label" htmlFor="branch_id">
                                            Cabang {!isEdit && required}
                                        </label>
                                        <select id="branch_id" className="form-input" value={data.branch_id} onChange={(event) => set('branch_id', event.target.value)} disabled={isEdit}>
                                            {branches.map((branch) => (
                                                <option key={branch.id} value={branch.id}>
                                                    {branch.name}
                                                </option>
                                            ))}
                                        </select>
                                        <p className="form-hint">Cabang yang Kepala Cabangnya berhalangan dan mendelegasikan kepada Anda. Jika Area Manager yang mengajukan, level Area Manager disetujui GM.</p>
                                    </div>
                                )}
                                <div>
                                    <label className="form-label" htmlFor="customer_name">
                                        Nama nasabah {required}
                                    </label>
                                    <input id="customer_name" value={data.customer_name} onChange={(event) => set('customer_name', event.target.value)} className="form-input" required />
                                    {errors.customer_name && <p className="form-error">{errors.customer_name}</p>}
                                </div>
                                <div>
                                    <label className="form-label" htmlFor="customer_address">
                                        Alamat
                                    </label>
                                    <input id="customer_address" value={data.customer_address} onChange={(event) => set('customer_address', event.target.value)} className="form-input" />
                                </div>
                            </div>
                        </section>

                        {/* 2. Barang jaminan (bisa lebih dari satu dalam satu SBG) */}
                        <section className="card p-5 sm:p-6">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-base font-semibold text-slate-900">2. Produk dan barang jaminan</h2>
                                    <p className="mt-1 text-xs text-slate-500">Satu SBG boleh berisi beberapa barang jaminan; satu barang hanya boleh dibukukan dalam satu SBG.</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setCollaterals((items) => [...items, withKey(blankCollateral())]);
                                        focusLast('[data-collateral-category]');
                                    }}
                                    className="btn btn-secondary btn-sm shrink-0"
                                >
                                    + Tambah barang
                                </button>
                            </div>

                            <div className="mt-4 grid gap-3 sm:grid-cols-2 sm:items-start">
                                <div>
                                    <label className="form-label" htmlFor="product_id">
                                        Produk gadai {required}
                                    </label>
                                    <select id="product_id" className="form-input" value={data.product_id} onChange={(event) => changeProduct(event.target.value)} required>
                                        <option value="">Pilih produk</option>
                                        {products.map((product) => (
                                            <option key={product.id} value={product.id}>
                                                {product.name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.product_id && <p className="form-error">{errors.product_id}</p>}
                                </div>
                                <p className={cx('rounded-xl px-3.5 py-2.5 text-xs sm:mt-6', usesHps ? 'bg-sky-50 text-sky-800' : 'bg-slate-50 text-slate-600')}>
                                    {usesHps === null && 'Produk menentukan dasar taksiran: produk emas memakai STLE, gadai elektronik memakai HPS.'}
                                    {usesHps === true && 'Gadai elektronik: barang Handphone/Laptop dipilih dari Master HPS; taksiran = harga HPS × jumlah.'}
                                    {usesHps === false && 'Produk emas: taksiran = (karat / karat maksimal) × STLE × berat bersih.'}
                                </p>
                            </div>

                            {collateralErrors.length > 0 && (
                                <ul className="mt-4 space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                                    {collateralErrors.map((message) => (
                                        <li key={message}>{message}</li>
                                    ))}
                                </ul>
                            )}

                            <datalist id="collateral-units">
                                {units.map((unit) => (
                                    <option key={unit} value={unit} />
                                ))}
                            </datalist>
                            <div className="mt-4 space-y-3">
                                {collaterals.map((item, index) => (
                                    <div key={item.key} className="rounded-2xl border border-slate-200 p-4">
                                        <div className="mb-3 flex items-center justify-between">
                                            <span className="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                                <span className="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{index + 1}</span>
                                                Barang jaminan
                                            </span>
                                            {collaterals.length > 1 && (
                                                <button type="button" onClick={() => setCollaterals((items) => items.filter((_, position) => position !== index))} className="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            )}
                                        </div>
                                        <div className="grid gap-3 sm:grid-cols-12 sm:items-end">
                                            <div className="sm:col-span-5">
                                                <label className="form-label" htmlFor={`collateral_category_${index}`}>
                                                    Kategori {required}
                                                </label>
                                                <select data-collateral-category id={`collateral_category_${index}`} value={item.collateral_category_id} onChange={(event) => updateCollateral(index, 'collateral_category_id', event.target.value)} className="form-input" required>
                                                    <option value="">Pilih kategori</option>
                                                    {categoryOptions.map((category) => (
                                                        <option key={category.id} value={category.id}>
                                                            {category.name}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            {hpsTypeOf(item) ? (
                                                <HpsPicker item={item} index={index} options={hpsOptions(hpsTypeOf(item))} label={hpsLabel(hpsTypeOf(item))} required={required} onChange={(key, value) => updateCollateral(index, key, value)} />
                                            ) : (
                                                <div className="sm:col-span-7">
                                                    <label className="form-label" htmlFor={`collateral_description_${index}`}>
                                                        Nama / uraian barang {required}
                                                    </label>
                                                    <input id={`collateral_description_${index}`} value={item.description} onChange={(event) => updateCollateral(index, 'description', event.target.value)} placeholder="mis. Kalung, Cincin DTM, Emasku" className="form-input" required />
                                                </div>
                                            )}
                                            <div className="sm:col-span-2">
                                                <label className="form-label" htmlFor={`collateral_quantity_${index}`}>
                                                    Jumlah {required}
                                                </label>
                                                <input type="number" min="1" max="9999" step="1" id={`collateral_quantity_${index}`} value={item.quantity} onChange={(event) => updateCollateral(index, 'quantity', event.target.value)} className="form-input" required />
                                            </div>
                                            <div className="sm:col-span-2">
                                                <label className="form-label" htmlFor={`collateral_unit_${index}`}>
                                                    Satuan {required}
                                                </label>
                                                <input list="collateral-units" maxLength={20} id={`collateral_unit_${index}`} value={item.unit} onChange={(event) => updateCollateral(index, 'unit', event.target.value)} placeholder="pcs" className="form-input" required />
                                            </div>
                                            {!hpsTypeOf(item) && (
                                                <>
                                                    <div className="sm:col-span-2">
                                                        <label className="form-label" htmlFor={`collateral_karat_${index}`}>
                                                            Karatase {required}
                                                        </label>
                                                        <input
                                                            type="number"
                                                            min={karatRange(item)[0]}
                                                            max={karatRange(item)[1]}
                                                            step="1"
                                                            id={`collateral_karat_${index}`}
                                                            value={item.karat}
                                                            onChange={(event) => updateCollateral(index, 'karat', event.target.value)}
                                                            placeholder={`${karatRange(item)[0]}–${karatRange(item)[1]}`}
                                                            title={`Karatase ${karatRange(item)[0]} sampai ${karatRange(item)[1]} karat`}
                                                            className={cx('form-input', readOnlyClass(item))}
                                                            readOnly={isPreciousMetal(item)}
                                                            required
                                                        />
                                                    </div>
                                                    <div className="sm:col-span-2">
                                                        <label className="form-label" htmlFor={`collateral_max_karat_${index}`}>
                                                            Karat maks.
                                                        </label>
                                                        <input type="number" id={`collateral_max_karat_${index}`} value={maxKarat} className="form-input bg-slate-50 text-slate-500" disabled title={`Karat maksimal tetap ${maxKarat} karat`} />
                                                    </div>
                                                    <div className="sm:col-span-2">
                                                        <label className="form-label" htmlFor={`collateral_gross_${index}`}>
                                                            Berat kotor (gr) {required}
                                                        </label>
                                                        <input type="number" min="0.01" step="0.01" id={`collateral_gross_${index}`} value={item.gross_weight} onChange={(event) => updateCollateral(index, 'gross_weight', event.target.value)} placeholder="mis. 8,51" className={cx('form-input', grossBelowNet(item) && 'border-rose-400 ring-2 ring-rose-100')} aria-invalid={grossBelowNet(item)} required />
                                                    </div>
                                                    <div className="sm:col-span-2">
                                                        <label className="form-label" htmlFor={`collateral_weight_${index}`}>
                                                            Berat bersih (gr) {required}
                                                        </label>
                                                        <input type="number" min="0.01" step="0.01" id={`collateral_weight_${index}`} value={item.net_weight} onChange={(event) => updateCollateral(index, 'net_weight', event.target.value)} placeholder="mis. 8,21" className="form-input" required />
                                                    </div>
                                                    {isPreciousMetal(item) && <p className="text-xs text-slate-500 sm:col-span-12">Kategori logam mulia (LM): karatase tetap {preciousMetalKarat} karat dan tidak perlu diisi.</p>}
                                                    {grossBelowNet(item) && <p className="form-error sm:col-span-12">Berat kotor tidak boleh lebih kecil dari berat bersih.</p>}
                                                </>
                                            )}
                                            <div className="sm:col-span-12">
                                                <span className="form-label">Taksiran (dihitung sistem)</span>
                                                <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-2 text-sm">
                                                    <p className="font-semibold text-slate-900">{appraisal(item) === null ? '-' : formatRupiah(appraisal(item))}</p>
                                                    <p className="text-[11px] text-slate-500">{appraisalFormula(item)}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                            <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                                <span className="text-slate-600">
                                    {collaterals.length} barang ·{' '}
                                    {usesHps ? (
                                        <>
                                            Taksiran <span className="font-semibold">HPS</span> (Master HPS{companyCode ? ` untuk ${companyCode}` : ''})
                                        </>
                                    ) : (
                                        <>
                                            STLE <span className="font-semibold">{stle ? formatRupiah(stle) : 'belum diatur'}</span> (Master STLE)
                                        </>
                                    )}
                                </span>
                                <span>
                                    Total taksiran <span className="font-semibold text-slate-900">{formatRupiah(totalAppraisal)}</span>
                                </span>
                            </div>
                            <p className="mt-2 text-xs text-slate-500">
                                {usesHps
                                    ? 'Rumus gadai elektronik: harga HPS (Master HPS) saat pengajuan × jumlah. Total taksiran = jumlah taksiran semua barang.'
                                    : `Rumus emas: (karat / karat maksimal) × STLE × berat bersih. Karat maksimal tetap ${maxKarat} karat. Karatase dibatasi sesuai kategori (rentangnya tertera di kolom Karatase). Total taksiran = jumlah taksiran semua barang.`}
                            </p>
                            {!usesHps && !stle && <p className="mt-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">STLE perusahaan ini belum diatur di Master STLE, sehingga taksiran belum dapat dihitung. Hubungi Admin.</p>}
                            {errors.stle && <p className="form-error">{errors.stle}</p>}
                        </section>

                        {/* 3. Transaksi */}
                        <section className="card p-5 sm:p-6">
                            <h2 className="text-base font-semibold text-slate-900">3. Data transaksi dan deviasi</h2>
                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                {/* Checklist jenis deviasi (boleh lebih dari satu); isian tiap deviasi tampil sesuai centangan */}
                                <div className="sm:col-span-2" ref={deviationBox} onKeyDown={(event) => event.key === 'Escape' && setDeviationOpen(false)}>
                                    <span className="form-label" id="deviation_types_label">
                                        Jenis deviasi yang diajukan {required}
                                    </span>
                                    <div className="relative">
                                        <button type="button" onClick={() => setDeviationOpen(!deviationOpen)} aria-expanded={deviationOpen} aria-labelledby="deviation_types_label" className="form-input flex min-h-11 w-full items-center justify-between gap-2 text-left">
                                            <span className="flex flex-wrap gap-1.5">
                                                {data.deviation_types.length === 0 && <span className="text-slate-400">Pilih jenis deviasi (boleh lebih dari satu)</span>}
                                                {data.deviation_types.map((type) => (
                                                    <span key={type} className="badge bg-brand-50 text-brand-700 ring-brand-200">
                                                        {deviationLabels[type]}
                                                    </span>
                                                ))}
                                            </span>
                                            <svg className={cx('h-4 w-4 shrink-0 text-slate-400 transition', deviationOpen && 'rotate-180')} fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        {deviationOpen && (
                                            <div className="card absolute z-20 mt-2 w-full p-2 shadow-lg">
                                                {deviationChecklist.map((type) => (
                                                    <label key={type.value} className="flex cursor-pointer items-start gap-3 rounded-lg px-3 py-2 hover:bg-slate-50">
                                                        <input type="checkbox" value={type.value} checked={isSelected(type.value)} onChange={() => toggleDeviation(type.value)} className="mt-0.5 rounded border-slate-300 text-brand-600" />
                                                        <span>
                                                            <span className="block text-sm font-medium text-slate-800">{type.label}</span>
                                                            <span className="block text-xs text-slate-500">{type.hint}</span>
                                                        </span>
                                                    </label>
                                                ))}
                                                {!usesHps && (
                                                    <label className="flex cursor-not-allowed items-start gap-3 rounded-lg px-3 py-2 opacity-60" title="Deviasi STLE ditunda sampai ada keputusan manajemen">
                                                        <input type="checkbox" disabled className="mt-0.5 rounded border-slate-300" />
                                                        <span>
                                                            <span className="block text-sm font-medium text-slate-800">
                                                                STLE <span className="badge ml-1 bg-slate-100 text-slate-600 ring-slate-300">Ditunda</span>
                                                            </span>
                                                            <span className="block text-xs text-slate-500">Menunggu keputusan manajemen</span>
                                                        </span>
                                                    </label>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                    <p className="form-hint">Centang semua deviasi yang diajukan. Isian untuk setiap deviasi muncul sesuai centangan dan dicek ke master deviasi.</p>
                                    {deviationErrors.map((message) => (
                                        <p key={message} className="form-error">
                                            {message}
                                        </p>
                                    ))}
                                </div>
                                <div className="sm:col-span-2">
                                    <span className="form-label">Jenis transaksi {required}</span>
                                    <div className="grid grid-cols-2 gap-3">
                                        {transactionTypes.map((type) => (
                                            <label
                                                key={type.value}
                                                className={cx(
                                                    'flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium transition',
                                                    data.transaction_type === type.value ? 'border-brand-500 bg-brand-50 text-brand-700 ring-2 ring-brand-100' : 'border-slate-300 text-slate-600 hover:bg-slate-50',
                                                )}
                                            >
                                                <input type="radio" name="transaction_type" value={type.value} checked={data.transaction_type === type.value} onChange={() => set('transaction_type', type.value)} className="text-brand-600" /> {type.label}
                                            </label>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <label className="form-label" htmlFor="disbursement">
                                        Pembiayaan yang diajukan (Rp) {required}
                                    </label>
                                    <RupiahInput id="disbursement" value={data.disbursement} onChange={(value) => set('disbursement', value)} placeholder="mis. 41.160.000" required />
                                    <p className="form-hint">Limit dihitung per transaksi gadai.</p>
                                    {errors.disbursement && <p className="form-error">{errors.disbursement}</p>}
                                </div>
                                <div>
                                    <label className="form-label" htmlFor="total_outstanding">
                                        Total OS nasabah (Rp)
                                    </label>
                                    <RupiahInput id="total_outstanding" value={data.total_outstanding} onChange={(value) => set('total_outstanding', value)} />
                                </div>
                                <div>
                                    <span className="form-label">Total taksiran (Rp)</span>
                                    <p className="form-input bg-slate-50 font-semibold">{formatRupiah(totalAppraisal)}</p>
                                    <p className="form-hint">Jumlah taksiran semua barang jaminan (bagian 2).</p>
                                </div>
                                <div>
                                    <span className="form-label">Default LTV (%)</span>
                                    <p className="form-input bg-slate-50 font-semibold">{formatPercent(evaluation?.normals?.ltv)}</p>
                                    <p className="form-hint">Dari Master LTV sesuai kategori barang jaminan (yang paling ketat bila lebih dari satu).</p>
                                </div>
                                {isSelected('ltv') && (
                                    <div className="min-w-0">
                                        <label className="form-label" htmlFor="ltv_requested">
                                            LTV yang diminta (%) {required}
                                        </label>
                                        <input id="ltv_requested" type="number" step="0.01" min="0" value={data.ltv_requested} onChange={(event) => set('ltv_requested', event.target.value)} className="form-input" required placeholder="Di atas default LTV" />
                                        <p className="form-hint">Deviasi LTV: isi LTV di atas default LTV.</p>
                                        {errors.ltv_requested && <p className="form-error">{errors.ltv_requested}</p>}
                                    </div>
                                )}
                                <div>
                                    <span className="form-label">Default rate (%)</span>
                                    <p className="form-input bg-slate-50 font-semibold">{formatPercent(evaluation?.normals?.rate)}</p>
                                    <p className="form-hint">Dari Master Sewa sesuai produk gadai.</p>
                                </div>
                                {isSelected('rate') && (
                                    <div className="min-w-0">
                                        <label className="form-label" htmlFor="rate_requested">
                                            Rate sewa yang diminta (%) {required}
                                        </label>
                                        <input id="rate_requested" type="number" step="0.01" min="0" value={data.rate_requested} onChange={(event) => set('rate_requested', event.target.value)} className="form-input" required placeholder="Di bawah default rate" />
                                        <p className="form-hint">Deviasi Sewa (Rate): isi rate di bawah default rate.</p>
                                        {errors.rate_requested && <p className="form-error">{errors.rate_requested}</p>}
                                    </div>
                                )}
                                {(!isSelected('ltv') || !isSelected('rate')) && <p className="text-xs text-slate-500 sm:col-span-2">LTV dan rate yang tidak dicentang sebagai deviasi memakai nilai default.</p>}
                                <div className="sm:col-span-2">
                                    <span className="form-label">Maksimal Pembiayaan (Rp)</span>
                                    <p className="form-input bg-slate-50 font-semibold">{maxFinancing === null ? '-' : formatRupiah(maxFinancing)}</p>
                                    <p className="form-hint">
                                        {financingLtv ? `Total taksiran × ${formatPercent(financingLtv)} (${financingLtvIsDefault ? 'default LTV' : 'LTV yang diajukan'})` : 'Total taksiran × LTV; muncul setelah barang jaminan dan default LTV tersedia.'}
                                    </p>
                                </div>

                                {/* Biaya administrasi (SE 018) dan Deviasi Biaya Administrasi */}
                                {isSelected('admin') && (
                                    <div className="min-w-0 rounded-2xl border border-slate-200 p-4 sm:col-span-2">
                                        <p className="text-sm font-semibold text-slate-800">Biaya administrasi</p>
                                        <div className="mt-3 grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <span className="form-label">Biaya administrasi normal (Rp)</span>
                                                <p className="form-input bg-slate-50 font-semibold">{evaluation?.normals?.admin_fee != null ? formatRupiah(evaluation.normals.admin_fee) : '-'}</p>
                                                <p className="form-hint">Otomatis dari Master Biaya Administrasi sesuai produk dan uang pinjaman.</p>
                                            </div>
                                            <div>
                                                <label className="form-label" htmlFor="admin_fee_requested">
                                                    Biaya administrasi yang diajukan (Rp) {required}
                                                </label>
                                                <RupiahInput id="admin_fee_requested" value={data.admin_fee_requested} onChange={(value) => set('admin_fee_requested', value)} placeholder="Di bawah biaya normal" required />
                                                {evaluation?.normals?.admin_fee ? (
                                                    <div className="mt-2 flex flex-wrap gap-2">
                                                        <button type="button" className="btn btn-secondary btn-sm" onClick={() => set('admin_fee_requested', String(Math.round(evaluation.normals.admin_fee / 2)))}>
                                                            50%
                                                        </button>
                                                        <button type="button" className="btn btn-secondary btn-sm" onClick={() => set('admin_fee_requested', '0')}>
                                                            Bebas biaya
                                                        </button>
                                                    </div>
                                                ) : null}
                                                <p className="form-hint">Isi keringanan yang diminta (mis. 50%). Di bawah biaya normal menjadi Deviasi Biaya Administrasi, disetujui sampai GM Sales &amp; Distribution.</p>
                                                {errors.admin_fee_requested && <p className="form-error">{errors.admin_fee_requested}</p>}
                                            </div>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </section>

                        {/* 4. Pinjaman aktif nasabah (Deviasi One Obligor), tampil bila One Obligor dicentang */}
                        {isSelected('one_obligor') && (
                            <section className="card p-5 sm:p-6">
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <h2 className="text-base font-semibold text-slate-900">4. Pinjaman aktif nasabah (One Obligor)</h2>
                                        <p className="mt-1 text-xs text-slate-500">
                                            Rinci pinjaman aktif nasabah ini (di luar pinjaman baru). Total di atas Rp {formatNumber(oneObligorLimit)} menjadi Deviasi One Obligor, disetujui sampai Direktur Utama &amp; Direktur Keuangan. Rincian ikut
                                            tercetak di lampiran.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setActiveLoans((loans) => [...loans, withKey({ disbursed_on: '', sbg_number: '', amount: '' })]);
                                            focusLast('[data-active-loan-date]');
                                        }}
                                        className="btn btn-secondary btn-sm shrink-0"
                                    >
                                        + Tambah pinjaman
                                    </button>
                                </div>

                                {activeLoanErrors.length > 0 && (
                                    <ul className="mt-4 space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                                        {activeLoanErrors.map((message) => (
                                            <li key={message}>{message}</li>
                                        ))}
                                    </ul>
                                )}

                                {activeLoans.length === 0 ? (
                                    <p className="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-500">Tidak ada pinjaman aktif yang dirinci. Tambahkan bila nasabah masih memiliki pinjaman aktif.</p>
                                ) : (
                                    <>
                                        <div className="mt-4 space-y-3">
                                            <div className="hidden grid-cols-12 gap-3 px-1 text-xs font-semibold text-slate-500 sm:grid">
                                                <span className="col-span-1">No</span>
                                                <span className="col-span-3">Tanggal pencairan {required}</span>
                                                <span className="col-span-4">Nomor SBG {required}</span>
                                                <span className="col-span-3">Nominal pinjaman (Rp) {required}</span>
                                            </div>
                                            {activeLoans.map((loan, index) => (
                                                <div key={loan.key} className="grid gap-3 rounded-2xl border border-slate-200 p-3 sm:grid-cols-12 sm:items-center sm:rounded-none sm:border-0 sm:p-0">
                                                    <span className="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 sm:col-span-1">{index + 1}</span>
                                                    <div className="sm:col-span-3">
                                                        <label className="form-label sm:sr-only" htmlFor={`active_loan_date_${index}`}>
                                                            Tanggal pencairan {required}
                                                        </label>
                                                        <input data-active-loan-date type="date" max={today} id={`active_loan_date_${index}`} value={loan.disbursed_on ?? ''} onChange={(event) => updateLoan(index, 'disbursed_on', event.target.value)} className="form-input" required />
                                                    </div>
                                                    <div className="sm:col-span-4">
                                                        <label className="form-label sm:sr-only" htmlFor={`active_loan_sbg_${index}`}>
                                                            Nomor SBG {required}
                                                        </label>
                                                        <input maxLength={50} id={`active_loan_sbg_${index}`} value={loan.sbg_number ?? ''} onChange={(event) => updateLoan(index, 'sbg_number', event.target.value)} placeholder="Nomor SBG" className="form-input" required />
                                                    </div>
                                                    <div className="sm:col-span-3">
                                                        <label className="form-label sm:sr-only" htmlFor={`active_loan_amount_${index}`}>
                                                            Nominal pinjaman (Rp) {required}
                                                        </label>
                                                        <input inputMode="numeric" autoComplete="off" id={`active_loan_amount_${index}`} value={formatNumber(loan.amount)} onChange={(event) => updateLoan(index, 'amount', digitsOnly(event.target.value))} placeholder="mis. 150.000.000" className="form-input text-right" required />
                                                    </div>
                                                    <button type="button" onClick={() => setActiveLoans((loans) => loans.filter((_, position) => position !== index))} className="h-8 w-8 justify-self-end rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 sm:col-span-1" title="Hapus pinjaman">
                                                        &times;
                                                    </button>
                                                </div>
                                            ))}
                                        </div>
                                        <div className={cx('mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm', isOneObligor ? 'border border-amber-200 bg-amber-50 text-amber-800' : 'bg-slate-50 text-slate-600')}>
                                            <span>
                                                {activeLoans.length} pinjaman aktif · batas One Obligor Rp {formatNumber(oneObligorLimit)}
                                            </span>
                                            <span>
                                                Total pinjaman aktif <span className="font-semibold">{formatRupiah(totalActiveLoans)}</span>
                                            </span>
                                            {isOneObligor && <p className="w-full text-xs font-semibold">Melebihi batas: pengajuan ini masuk Deviasi One Obligor.</p>}
                                        </div>
                                    </>
                                )}
                            </section>
                        )}

                        {/* Alasan */}
                        <section className="card p-5 sm:p-6">
                            <div className="flex items-center justify-between">
                                <h2 className="text-base font-semibold text-slate-900">{isSelected('one_obligor') ? 5 : 4}. Alasan pengajuan {required}</h2>
                                <button
                                    type="button"
                                    onClick={() => {
                                        set('reasons', [...data.reasons, '']);
                                        focusLast('[data-reason]');
                                    }}
                                    className="btn btn-secondary btn-sm"
                                >
                                    + Tambah butir
                                </button>
                            </div>
                            <p className="mt-1 text-xs text-slate-500">Wajib diisi minimal satu butir. Sub-butir (a, b, c) dapat ditulis di dalam butir yang sama.</p>
                            <div className="mt-4 space-y-3">
                                {data.reasons.map((reason, index) => (
                                    <div key={index} className="flex gap-3">
                                        <span className="mt-2.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">{index + 1}</span>
                                        <textarea data-reason value={reason ?? ''} onChange={(event) => set('reasons', data.reasons.map((item, position) => (position === index ? event.target.value : item)))} rows={2} className="form-input" placeholder="Tulis alasan" required={!hasReason} aria-required="true" />
                                        <button
                                            type="button"
                                            onClick={() => {
                                                const next = data.reasons.filter((_, position) => position !== index);
                                                set('reasons', next.length ? next : ['']);
                                            }}
                                            className="mt-2 h-8 w-8 shrink-0 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                            title="Hapus butir"
                                        >
                                            &times;
                                        </button>
                                    </div>
                                ))}
                            </div>
                            {errors.reasons && <p className="form-error">{errors.reasons}</p>}
                        </section>
                    </div>

                    {/* Panel evaluasi */}
                    <aside className="space-y-4 xl:sticky xl:top-24 xl:self-start">
                        <div className="card overflow-hidden">
                            <div className="flex items-center justify-between bg-brand-700 px-5 py-4 text-white">
                                <h2 className="font-semibold">Evaluasi deviasi</h2>
                                {loading && <span className="text-xs text-brand-100">Memeriksa…</span>}
                            </div>
                            <div className="space-y-4 p-5 text-sm">
                                {!evaluation ? (
                                    <p className="text-slate-500">Pilih produk, kategori barang jaminan, dan isi nilai transaksi untuk melihat deviasi.</p>
                                ) : (
                                    <div className="space-y-4">
                                        <dl className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                                            <div>
                                                <dt className="text-slate-500">Limit Kepala Cabang</dt>
                                                <dd className="font-semibold">{formatRupiah(evaluation.normals.loan_limit)}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-slate-500">{usesHps ? 'Dasar taksiran' : 'STLE normal'}</dt>
                                                <dd className="font-semibold">{usesHps ? 'HPS (Master HPS)' : formatRupiah(evaluation.normals.stle)}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-slate-500">Default LTV</dt>
                                                <dd className="font-semibold">{formatPercent(evaluation.normals.ltv)}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-slate-500">Default rate</dt>
                                                <dd className="font-semibold">{formatPercent(evaluation.normals.rate)}</dd>
                                            </div>
                                        </dl>

                                        {evaluation.errors.map((error) => (
                                            <p key={error} className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                                                {error}
                                            </p>
                                        ))}
                                        {selectionProblems.map((problem) => (
                                            <p key={problem} className="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800">
                                                {problem}
                                            </p>
                                        ))}

                                        <div>
                                            <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">Deviasi terdeteksi</p>
                                            {Object.keys(evaluation.deviations).length === 0 && <p className="mt-2 rounded-xl bg-emerald-50 p-3 text-xs text-emerald-700">Belum ada nilai yang melewati batas normal.</p>}
                                            <ul className="mt-2 space-y-2">
                                                {Object.entries(evaluation.deviations).map(([key, deviation]) => (
                                                    <li key={key} className="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs">
                                                        <span className="font-semibold text-amber-800">{deviation.label}</span>
                                                        <span className="text-amber-700">{deviation.level_label}</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>

                                        {Object.keys(evaluation.deviations).length > 0 && (
                                            <div className="rounded-xl bg-brand-50 p-3 text-xs text-brand-800">
                                                <p className="font-semibold">Rute approval</p>
                                                <p className="mt-1">{evaluation.route.join(' → ')}</p>
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="card space-y-3 p-5">
                            <button type="submit" className="btn btn-primary w-full" disabled={processing}>
                                {processing ? (
                                    <>
                                        <span className="spinner spinner-sm" /> Memproses…
                                    </>
                                ) : isEdit ? (
                                    'Simpan perubahan'
                                ) : (
                                    'Simpan draf'
                                )}
                            </button>
                            <Link href={cancelUrl} className="btn btn-secondary w-full">
                                Batal
                            </Link>
                            <p className="text-center text-xs text-slate-500">Setelah tersimpan, unggah lampiran wajib lalu ajukan dari halaman detail.</p>
                        </div>
                    </aside>
                </div>
            </form>
        </AppLayout>
    );
}
