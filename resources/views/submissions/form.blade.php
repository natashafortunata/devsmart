@php
    use App\Enums\DeviationType;
    use App\Models\Submission;
    $isEdit = $submission->exists;
    $selectedDeviations = array_values(old('deviation_types', $submission->deviation_types ?? []));
    $deviationLabels = collect(DeviationType::checklist())->mapWithKeys(fn (DeviationType $type) => [$type->value => $type->shortLabel()])->all();
    $deviationErrors = collect($errors->get('deviation_types*'))->flatten()->unique();
    $reasons = old('reasons', $submission->reasons ?: ['']);
    $collaterals = array_values(old('collaterals', $submission->exists
        ? $submission->collaterals->map(fn ($item) => [
            'collateral_category_id' => (string) $item->collateral_category_id,
            'description' => $item->description,
            'quantity' => $item->quantity ?: 1,
            'unit' => $item->unit ?: 'pcs',
            'karat' => $item->karat,
            'max_karat' => $item->max_karat ?: config('smart.max_karat'),
            'gross_weight' => $item->gross_weight !== null ? (float) $item->gross_weight : '',
            'net_weight' => $item->net_weight !== null ? (float) $item->net_weight : '',
        ])->all()
        : []));
    $activeLoans = array_values(old('active_loans', $submission->exists
        ? $submission->activeLoans->map(fn ($loan) => [
            'disbursed_on' => $loan->disbursed_on?->format('Y-m-d'),
            'sbg_number' => $loan->sbg_number,
            'amount' => (string) (int) round((float) $loan->amount),
        ])->all()
        : []));
    $collateralErrors = collect($errors->get('collaterals*'))->flatten()->unique();
    $activeLoanErrors = collect($errors->get('active_loans*'))->flatten()->unique();
    $oneObligorLimit = (int) config('smart.one_obligor_limit');
    $branchId = old('branch_id', $submission->branch_id ?? $branches->first()?->id);
@endphp
<x-layouts.app :title="$isEdit ? 'Ubah pengajuan' : 'Buat pengajuan deviasi'" subtitle="Taksiran dihitung sistem dari karat, STLE (Master STLE), dan berat bersih; nilai lain diinput sesuai formulir gadai">
    <form method="POST" action="{{ $isEdit ? route('submissions.update', $submission) : route('submissions.store') }}"
          x-data="submissionForm({
              transactionType: @js(old('transaction_type', $submission->transaction_type)),
              selectedDeviations: @js($selectedDeviations),
              deviationLabels: @js($deviationLabels),
              reasons: @js(array_values($reasons)),
              collaterals: @js($collaterals),
              activeLoans: @js($activeLoans),
              oneObligorLimit: @js($oneObligorLimit),
              maxKarat: @js((int) config('smart.max_karat')),
              branchId: @js((string) $branchId),
              ltvRequested: @js((string) old('ltv_requested', $submission->ltv_requested)),
              preciousMetalCategoryIds: @js($categories->where('is_precious_metal', true)->pluck('id')->map(fn ($id) => (string) $id)->values()),
              preciousMetalKarat: @js(\App\Models\CollateralCategory::PRECIOUS_METAL_KARAT),
              stleByBranch: @js($stleByBranch),
              evaluateUrl: @js(route('submissions.evaluate')),
              csrf: @js(csrf_token()),
          })"
          @input.debounce="queueEvaluate()" @change="queueEvaluate()">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                {{-- Data nasabah --}}
                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">1. Data nasabah</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @if ($branches->count() > 1 || ! auth()->user()->role->isBranchUser())
                            <div class="sm:col-span-2">
                                <label class="form-label" for="branch_id">Cabang</label>
                                <select id="branch_id" name="branch_id" class="form-input" x-model="branchId" @disabled($isEdit)>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(old('branch_id', $submission->branch_id) == $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                <p class="form-hint">Cabang yang Kepala Cabangnya berhalangan dan mendelegasikan kepada Anda. Jika Area Manager yang mengajukan, level Area Manager disetujui GM.</p>
                            </div>
                        @endif
                        <div>
                            <label class="form-label" for="customer_name">Nama nasabah <span class="text-rose-500">*</span></label>
                            <input id="customer_name" name="customer_name" value="{{ old('customer_name', $submission->customer_name) }}" class="form-input" required>
                            @error('customer_name')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="customer_address">Alamat</label>
                            <input id="customer_address" name="customer_address" value="{{ old('customer_address', $submission->customer_address) }}" class="form-input">
                        </div>
                    </div>
                </section>

                {{-- Barang jaminan (bisa lebih dari satu dalam satu SBG) --}}
                <section class="card p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">2. Barang jaminan</h2>
                            <p class="mt-1 text-xs text-slate-500">Satu SBG boleh berisi beberapa barang jaminan; satu barang hanya boleh dibukukan dalam satu SBG.</p>
                        </div>
                        <button type="button" @click="addCollateral()" class="btn btn-secondary btn-sm shrink-0">+ Tambah barang</button>
                    </div>

                    @if ($collateralErrors->isNotEmpty())
                        <ul class="mt-4 space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                            @foreach ($collateralErrors as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    @endif

                    <datalist id="collateral-units">
                        @foreach (\App\Models\SubmissionCollateral::UNITS as $unit)<option value="{{ $unit }}"></option>@endforeach
                    </datalist>
                    <div class="mt-4 space-y-3">
                        <template x-for="(item, index) in collaterals" :key="item.key">
                            <div class="rounded-2xl border border-slate-200 p-4">
                                <div class="mb-3 flex items-center justify-between">
                                    <span class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700" x-text="index + 1"></span>
                                        Barang jaminan
                                    </span>
                                    <button type="button" x-show="collaterals.length > 1" @click="removeCollateral(index)" class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-12 sm:items-end">
                                    <div class="sm:col-span-5">
                                        <label class="form-label" :for="`collateral_category_${index}`">Kategori <span class="text-rose-500">*</span></label>
                                        <select data-collateral-category :id="`collateral_category_${index}`" :name="`collaterals[${index}][collateral_category_id]`" x-model="item.collateral_category_id" @change="applyCategoryKarat(item)" class="form-input" required>
                                            <option value="">Pilih kategori</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-7">
                                        <label class="form-label" :for="`collateral_description_${index}`">Nama / uraian barang <span class="text-rose-500">*</span></label>
                                        <input :id="`collateral_description_${index}`" :name="`collaterals[${index}][description]`" x-model="item.description" placeholder="mis. Kalung, Cincin DTM, Emasku" class="form-input" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_quantity_${index}`">Jumlah <span class="text-rose-500">*</span></label>
                                        <input type="number" min="1" max="9999" step="1" :id="`collateral_quantity_${index}`" :name="`collaterals[${index}][quantity]`" x-model="item.quantity" class="form-input" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_unit_${index}`">Satuan <span class="text-rose-500">*</span></label>
                                        <input list="collateral-units" maxlength="20" :id="`collateral_unit_${index}`" :name="`collaterals[${index}][unit]`" x-model="item.unit" placeholder="pcs" class="form-input" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_karat_${index}`">Karatase <span class="text-rose-500">*</span></label>
                                        <input type="number" min="1" :max="item.max_karat || maxKarat" step="1" :id="`collateral_karat_${index}`" :name="`collaterals[${index}][karat]`" x-model="item.karat" placeholder="mis. 21" class="form-input" :class="isPreciousMetal(item) && 'bg-slate-50 text-slate-500'" :readonly="isPreciousMetal(item)" required>                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_max_karat_${index}`">Karat maks.</label>
                                        <input type="number" min="1" max="99" step="1" :id="`collateral_max_karat_${index}`" :name="`collaterals[${index}][max_karat]`" x-model="item.max_karat" class="form-input" :class="isPreciousMetal(item) && 'bg-slate-50 text-slate-500'" :readonly="isPreciousMetal(item)">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_gross_${index}`">Berat kotor (gr) <span class="text-rose-500">*</span></label>
                                        <input type="number" min="0.01" step="0.01" :id="`collateral_gross_${index}`" :name="`collaterals[${index}][gross_weight]`" x-model="item.gross_weight" placeholder="mis. 8,51" class="form-input" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_weight_${index}`">Berat bersih (gr) <span class="text-rose-500">*</span></label>
                                        <input type="number" min="0.01" step="0.01" :max="item.gross_weight || null" :id="`collateral_weight_${index}`" :name="`collaterals[${index}][net_weight]`" x-model="item.net_weight" placeholder="mis. 8,21" class="form-input" required>
                                    </div>
                                    <p x-show="isPreciousMetal(item)" x-cloak class="text-xs text-slate-500 sm:col-span-12">Kategori logam mulia (LM): karatase tetap {{ \App\Models\CollateralCategory::PRECIOUS_METAL_KARAT }} karat dan tidak perlu diisi.</p>
                                    <p x-show="Number(item.net_weight) > Number(item.gross_weight) && item.gross_weight !== ''" x-cloak class="form-error sm:col-span-12">Berat bersih tidak boleh lebih besar dari berat kotor.</p>
                                    <div class="sm:col-span-12">
                                        <span class="form-label">Taksiran (dihitung sistem)</span>
                                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3.5 py-2 text-sm">
                                            <p class="font-semibold text-slate-900" x-text="appraisal(item) === null ? '-' : formatRupiah(appraisal(item))"></p>
                                            <p class="text-[11px] text-slate-500" x-text="appraisalFormula(item)"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                        <span class="text-slate-600"><span x-text="collaterals.length"></span> barang · STLE <span class="font-semibold" x-text="stle ? formatRupiah(stle) : 'belum diatur'"></span> (Master STLE)</span>
                        <span>Total taksiran <span class="font-semibold text-slate-900" x-text="formatRupiah(totalAppraisal)"></span></span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Rumus: (karat / karat maksimal) × STLE × berat bersih. Karat maksimal bawaan {{ config('smart.max_karat') }} karat. Total taksiran = jumlah taksiran semua barang.</p>
                    <template x-if="!stle">
                        <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">STLE perusahaan ini belum diatur di Master STLE, sehingga taksiran belum dapat dihitung. Hubungi Admin.</p>
                    </template>
                    @error('stle')<p class="form-error">{{ $message }}</p>@enderror
                </section>

                {{-- Transaksi --}}
                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">3. Data transaksi dan deviasi</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        {{-- Checklist jenis deviasi (boleh lebih dari satu); isian tiap deviasi tampil sesuai centangan --}}
                        <div class="sm:col-span-2" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                            <span class="form-label" id="deviation_types_label">Jenis deviasi yang diajukan <span class="text-rose-500">*</span></span>
                            <div class="relative">
                                <button type="button" @click="open = !open" :aria-expanded="open" aria-labelledby="deviation_types_label"
                                        class="form-input flex min-h-11 w-full items-center justify-between gap-2 text-left">
                                    <span class="flex flex-wrap gap-1.5">
                                        <template x-if="selectedDeviations.length === 0">
                                            <span class="text-slate-400">Pilih jenis deviasi (boleh lebih dari satu)</span>
                                        </template>
                                        <template x-for="type in selectedDeviations" :key="type">
                                            <span class="badge bg-brand-50 text-brand-700 ring-brand-200" x-text="deviationLabels[type]"></span>
                                        </template>
                                    </span>
                                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="open" x-cloak x-transition.opacity class="card absolute z-20 mt-2 w-full p-2 shadow-lg">
                                    @foreach (DeviationType::checklist() as $type)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-lg px-3 py-2 hover:bg-slate-50">
                                            <input type="checkbox" name="deviation_types[]" value="{{ $type->value }}" x-model="selectedDeviations" class="mt-0.5 rounded border-slate-300 text-brand-600">
                                            <span>
                                                <span class="block text-sm font-medium text-slate-800">{{ $type->shortLabel() }}</span>
                                                <span class="block text-xs text-slate-500">{{ $type->hint() }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                    <label class="flex cursor-not-allowed items-start gap-3 rounded-lg px-3 py-2 opacity-60" title="Deviasi STLE ditunda sampai ada keputusan manajemen">
                                        <input type="checkbox" disabled class="mt-0.5 rounded border-slate-300">
                                        <span>
                                            <span class="block text-sm font-medium text-slate-800">STLE <span class="badge ml-1 bg-slate-100 text-slate-600 ring-slate-300">Ditunda</span></span>
                                            <span class="block text-xs text-slate-500">Menunggu keputusan manajemen</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                            <p class="form-hint">Centang semua deviasi yang diajukan. Isian untuk setiap deviasi muncul sesuai centangan dan dicek ke master deviasi.</p>
                            @foreach ($deviationErrors as $message)<p class="form-error">{{ $message }}</p>@endforeach
                        </div>
                        <div class="sm:col-span-2">
                            <span class="form-label">Jenis transaksi</span>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach (Submission::TRANSACTION_TYPES as $value => $label)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium transition"
                                           :class="transactionType === '{{ $value }}' ? 'border-brand-500 bg-brand-50 text-brand-700 ring-2 ring-brand-100' : 'border-slate-300 text-slate-600 hover:bg-slate-50'">
                                        <input type="radio" name="transaction_type" value="{{ $value }}" x-model="transactionType" class="text-brand-600"> {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="product_id">Produk gadai <span class="text-rose-500">*</span></label>
                            <select id="product_id" name="product_id" class="form-input" required>
                                <option value="">Pilih produk</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @selected(old('product_id', $submission->product_id) == $product->id)>{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="disbursement">Pembiayaan yang diajukan (Rp) <span class="text-rose-500">*</span></label>
                            <x-rupiah-input name="disbursement" :value="old('disbursement', $submission->disbursement)" placeholder="mis. 41.160.000" required />
                            <p class="form-hint">Limit dihitung per transaksi gadai.</p>
                        </div>
                        <div>
                            <label class="form-label" for="total_outstanding">Total OS nasabah (Rp)</label>
                            <x-rupiah-input name="total_outstanding" :value="old('total_outstanding', $submission->total_outstanding)" />
                        </div>
                        <div>
                            <span class="form-label">Total taksiran (Rp)</span>
                            <p class="form-input bg-slate-50 font-semibold" x-text="formatRupiah(totalAppraisal)"></p>
                            <p class="form-hint">Jumlah taksiran semua barang jaminan (bagian 2).</p>
                        </div>
                        <div>
                            <span class="form-label">Default LTV (%)</span>
                            <p class="form-input bg-slate-50 font-semibold" x-text="formatPercent(evaluation?.normals?.ltv)"></p>
                            <p class="form-hint">Dari Master LTV sesuai kategori barang jaminan (yang paling ketat bila lebih dari satu).</p>
                        </div>
                        <fieldset class="min-w-0" x-show="isSelected('ltv')" :disabled="!isSelected('ltv')">
                            <label class="form-label" for="ltv_requested">LTV yang diminta (%) <span class="text-rose-500">*</span></label>
                            <input id="ltv_requested" type="number" step="0.01" min="0" name="ltv_requested" x-model="ltvRequested" class="form-input" :required="isSelected('ltv')" placeholder="Di atas default LTV">
                            <p class="form-hint">Deviasi LTV: isi LTV di atas default LTV.</p>
                            @error('ltv_requested')<p class="form-error">{{ $message }}</p>@enderror
                        </fieldset>
                        <div>
                            <span class="form-label">Default rate (%)</span>
                            <p class="form-input bg-slate-50 font-semibold" x-text="formatPercent(evaluation?.normals?.rate)"></p>
                            <p class="form-hint">Dari Master Sewa sesuai produk gadai.</p>
                        </div>
                        <fieldset class="min-w-0" x-show="isSelected('rate')" :disabled="!isSelected('rate')">
                            <label class="form-label" for="rate_requested">Rate sewa yang diminta (%) <span class="text-rose-500">*</span></label>
                            <input id="rate_requested" type="number" step="0.01" min="0" name="rate_requested" value="{{ old('rate_requested', $submission->rate_requested) }}" class="form-input" :required="isSelected('rate')" placeholder="Di bawah default rate">
                            <p class="form-hint">Deviasi Sewa (Rate): isi rate di bawah default rate.</p>
                            @error('rate_requested')<p class="form-error">{{ $message }}</p>@enderror
                        </fieldset>
                        <p class="text-xs text-slate-500 sm:col-span-2" x-show="!isSelected('ltv') || !isSelected('rate')">LTV dan rate yang tidak dicentang sebagai deviasi memakai nilai default.</p>
                        <div class="sm:col-span-2">
                            <span class="form-label">Maksimal Pembiayaan (Rp)</span>
                            <p class="form-input bg-slate-50 font-semibold" x-text="maxFinancing === null ? '-' : formatRupiah(maxFinancing)"></p>
                            <p class="form-hint" x-text="financingLtv ? `Total taksiran × ${formatPercent(financingLtv)} (${financingLtvIsDefault ? 'default LTV' : 'LTV yang diajukan'})` : 'Total taksiran × LTV; muncul setelah barang jaminan dan default LTV tersedia.'"></p>
                        </div>

                        {{-- Biaya administrasi (SE 018) dan Deviasi Biaya Administrasi --}}
                        <fieldset class="min-w-0 rounded-2xl border border-slate-200 p-4 sm:col-span-2" x-show="isSelected('admin')" :disabled="!isSelected('admin')">
                            <p class="text-sm font-semibold text-slate-800">Biaya administrasi</p>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <span class="form-label">Biaya administrasi normal (Rp)</span>
                                    <p class="form-input bg-slate-50 font-semibold" x-text="evaluation?.normals?.admin_fee != null ? formatRupiah(evaluation.normals.admin_fee) : '-'"></p>
                                    <p class="form-hint">Otomatis dari Master Biaya Administrasi sesuai produk dan uang pinjaman.</p>
                                </div>
                                <div>
                                    <label class="form-label" for="admin_fee_requested">Biaya administrasi yang diajukan (Rp)</label>
                                    <x-rupiah-input name="admin_fee_requested" :value="old('admin_fee_requested', $submission->admin_fee_requested)" placeholder="Di bawah biaya normal" />
                                    <div class="mt-2 flex flex-wrap gap-2" x-show="evaluation?.normals?.admin_fee">
                                        <button type="button" class="btn btn-secondary btn-sm" @click="$dispatch('rupiah-set', { name: 'admin_fee_requested', value: String(Math.round(evaluation.normals.admin_fee / 2)) }); queueEvaluate()">50%</button>
                                        <button type="button" class="btn btn-secondary btn-sm" @click="$dispatch('rupiah-set', { name: 'admin_fee_requested', value: '0' }); queueEvaluate()">Bebas biaya</button>
                                    </div>
                                    <p class="form-hint">Isi keringanan yang diminta (mis. 50%). Di bawah biaya normal menjadi Deviasi Biaya Administrasi, disetujui sampai GM Sales &amp; Distribution.</p>
                                    @error('admin_fee_requested')<p class="form-error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </section>

                {{-- Pinjaman aktif nasabah (Deviasi One Obligor), tampil bila One Obligor dicentang --}}
                <section class="card p-5 sm:p-6" x-show="isSelected('one_obligor')">
                    <fieldset class="min-w-0" :disabled="!isSelected('one_obligor')">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">4. Pinjaman aktif nasabah (One Obligor)</h2>
                            <p class="mt-1 text-xs text-slate-500">Rinci pinjaman aktif nasabah ini (di luar pinjaman baru). Total di atas Rp {{ number_format($oneObligorLimit, 0, ',', '.') }} menjadi Deviasi One Obligor, disetujui sampai Direktur Utama &amp; Direktur Keuangan. Rincian ikut tercetak di lampiran.</p>
                        </div>
                        <button type="button" @click="addActiveLoan()" class="btn btn-secondary btn-sm shrink-0">+ Tambah pinjaman</button>
                    </div>

                    @if ($activeLoanErrors->isNotEmpty())
                        <ul class="mt-4 space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                            @foreach ($activeLoanErrors as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    @endif

                    <template x-if="activeLoans.length === 0">
                        <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-xs text-slate-500">Tidak ada pinjaman aktif yang dirinci. Tambahkan bila nasabah masih memiliki pinjaman aktif.</p>
                    </template>
                    <div class="mt-4 space-y-3" x-show="activeLoans.length > 0">
                        <div class="hidden grid-cols-12 gap-3 px-1 text-xs font-semibold text-slate-500 sm:grid">
                            <span class="col-span-1">No</span>
                            <span class="col-span-3">Tanggal pencairan</span>
                            <span class="col-span-4">Nomor SBG</span>
                            <span class="col-span-3">Nominal pinjaman (Rp)</span>
                        </div>
                        <template x-for="(loan, index) in activeLoans" :key="loan.key">
                            <div class="grid gap-3 rounded-2xl border border-slate-200 p-3 sm:grid-cols-12 sm:items-center sm:rounded-none sm:border-0 sm:p-0">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 sm:col-span-1" x-text="index + 1"></span>
                                <div class="sm:col-span-3">
                                    <label class="form-label sm:sr-only" :for="`active_loan_date_${index}`">Tanggal pencairan</label>
                                    <input data-active-loan-date type="date" max="{{ now()->toDateString() }}" :id="`active_loan_date_${index}`" :name="`active_loans[${index}][disbursed_on]`" x-model="loan.disbursed_on" class="form-input" required>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="form-label sm:sr-only" :for="`active_loan_sbg_${index}`">Nomor SBG</label>
                                    <input maxlength="50" :id="`active_loan_sbg_${index}`" :name="`active_loans[${index}][sbg_number]`" x-model="loan.sbg_number" placeholder="Nomor SBG" class="form-input" required>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="form-label sm:sr-only" :for="`active_loan_amount_${index}`">Nominal pinjaman (Rp)</label>
                                    <input inputmode="numeric" autocomplete="off" :id="`active_loan_amount_${index}`" :value="formatNumber(loan.amount)" @input="updateLoanAmount(loan, $event)" placeholder="mis. 150.000.000" class="form-input text-right" required>
                                    <input type="hidden" :name="`active_loans[${index}][amount]`" :value="loan.amount">
                                </div>
                                <button type="button" @click="removeActiveLoan(index)" class="h-8 w-8 justify-self-end rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 sm:col-span-1" title="Hapus pinjaman">&times;</button>
                            </div>
                        </template>
                    </div>
                    <div x-show="activeLoans.length > 0" class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl px-4 py-3 text-sm"
                         :class="isOneObligor ? 'border border-amber-200 bg-amber-50 text-amber-800' : 'bg-slate-50 text-slate-600'">
                        <span><span x-text="activeLoans.length"></span> pinjaman aktif · batas One Obligor Rp {{ number_format($oneObligorLimit, 0, ',', '.') }}</span>
                        <span>Total pinjaman aktif <span class="font-semibold" x-text="formatRupiah(totalActiveLoans)"></span></span>
                        <p x-show="isOneObligor" class="w-full text-xs font-semibold">Melebihi batas: pengajuan ini masuk Deviasi One Obligor.</p>
                    </div>
                    </fieldset>
                </section>

                {{-- Alasan --}}
                <section class="card p-5 sm:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900"><span x-text="isSelected('one_obligor') ? 5 : 4">5</span>. Alasan pengajuan</h2>
                        <button type="button" @click="addReason()" class="btn btn-secondary btn-sm">+ Tambah butir</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Minimal satu butir. Sub-butir (a, b, c) dapat ditulis di dalam butir yang sama.</p>
                    <div class="mt-4 space-y-3">
                        <template x-for="(reason, index) in reasons" :key="index">
                            <div class="flex gap-3">
                                <span class="mt-2.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700" x-text="index + 1"></span>
                                <textarea data-reason name="reasons[]" x-model="reasons[index]" rows="2" class="form-input" placeholder="Tulis alasan"></textarea>
                                <button type="button" @click="removeReason(index)" class="mt-2 h-8 w-8 shrink-0 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Hapus butir">&times;</button>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            {{-- Panel evaluasi --}}
            <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between bg-brand-700 px-5 py-4 text-white">
                        <h2 class="font-semibold">Evaluasi deviasi</h2>
                        <span x-show="loading" class="text-xs text-brand-100">Memeriksa…</span>
                    </div>
                    <div class="space-y-4 p-5 text-sm">
                        <template x-if="!evaluation">
                            <p class="text-slate-500">Pilih produk, kategori barang jaminan, dan isi nilai transaksi untuk melihat deviasi.</p>
                        </template>
                        <template x-if="evaluation">
                            <div class="space-y-4">
                                <dl class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                                    <div><dt class="text-slate-500">Limit Kepala Cabang</dt><dd class="font-semibold" x-text="formatRupiah(evaluation.normals.loan_limit)"></dd></div>
                                    <div><dt class="text-slate-500">STLE normal</dt><dd class="font-semibold" x-text="formatRupiah(evaluation.normals.stle)"></dd></div>
                                    <div><dt class="text-slate-500">Default LTV</dt><dd class="font-semibold" x-text="formatPercent(evaluation.normals.ltv)"></dd></div>
                                    <div><dt class="text-slate-500">Default rate</dt><dd class="font-semibold" x-text="formatPercent(evaluation.normals.rate)"></dd></div>
                                </dl>

                                <template x-for="error in evaluation.errors">
                                    <p class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700" x-text="error"></p>
                                </template>

                                <template x-for="problem in selectionProblems">
                                    <p class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-xs text-amber-800" x-text="problem"></p>
                                </template>

                                <div>
                                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Deviasi terdeteksi</p>
                                    <template x-if="Object.keys(evaluation.deviations).length === 0">
                                        <p class="mt-2 rounded-xl bg-emerald-50 p-3 text-xs text-emerald-700">Belum ada nilai yang melewati batas normal.</p>
                                    </template>
                                    <ul class="mt-2 space-y-2">
                                        <template x-for="(deviation, key) in evaluation.deviations" :key="key">
                                            <li class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs">
                                                <span class="font-semibold text-amber-800" x-text="deviation.label"></span>
                                                <span class="text-amber-700" x-text="deviation.level_label"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>

                                <div x-show="Object.keys(evaluation.deviations).length > 0" class="rounded-xl bg-brand-50 p-3 text-xs text-brand-800">
                                    <p class="font-semibold">Rute approval</p>
                                    <p class="mt-1" x-text="evaluation.route.join(' → ')"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="card space-y-3 p-5">
                    <button class="btn btn-primary w-full">{{ $isEdit ? 'Simpan perubahan' : 'Simpan draf' }}</button>
                    <a href="{{ $isEdit ? route('submissions.show', $submission) : route('submissions.index') }}" class="btn btn-secondary w-full">Batal</a>
                    <p class="text-center text-xs text-slate-500">Setelah tersimpan, unggah lampiran wajib lalu ajukan dari halaman detail.</p>
                </div>
            </aside>
        </div>
    </form>
</x-layouts.app>
