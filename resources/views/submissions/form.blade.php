@php
    use App\Models\Submission;
    $isEdit = $submission->exists;
    $facility = old('existing_facility', $submission->existing_facility ?? []);
    $reasons = old('reasons', $submission->reasons ?: ['']);
    $collaterals = array_values(old('collaterals', $submission->exists
        ? $submission->collaterals->map(fn ($item) => [
            'collateral_category_id' => (string) $item->collateral_category_id,
            'description' => $item->description,
            'karat' => $item->karat,
            'appraisal' => $item->appraisal !== null ? (int) $item->appraisal : '',
        ])->all()
        : []));
    $collateralErrors = collect($errors->get('collaterals*'))->flatten()->unique();
@endphp
<x-layouts.app :title="$isEdit ? 'Ubah pengajuan' : 'Buat pengajuan deviasi'" subtitle="Nilai diinput sesuai formulir gadai; sistem hanya membandingkan dengan master deviasi">
    <form method="POST" action="{{ $isEdit ? route('submissions.update', $submission) : route('submissions.store') }}"
          x-data="submissionForm({
              transactionType: @js(old('transaction_type', $submission->transaction_type)),
              reasons: @js(array_values($reasons)),
              collaterals: @js($collaterals),
              karatCategories: @js($categories->where('requires_karat', true)->pluck('id')->values()),
              evaluateUrl: @js(route('submissions.evaluate')),
              csrf: @js(csrf_token()),
          })"
          @input.debounce="queueEvaluate()" @change="queueEvaluate()">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                {{-- Data nasabah --}}
                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">1. Data nasabah</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @if ($branches->count() > 1 || ! auth()->user()->role->isBranchUser())
                            <div class="sm:col-span-2">
                                <label class="form-label" for="branch_id">Cabang</label>
                                <select id="branch_id" name="branch_id" class="form-input" @disabled($isEdit)>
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
                                <div class="grid gap-3 sm:grid-cols-6">
                                    <div class="sm:col-span-4">
                                        <label class="form-label" :for="`collateral_category_${index}`">Kategori <span class="text-rose-500">*</span></label>
                                        <select data-collateral-category :id="`collateral_category_${index}`" :name="`collaterals[${index}][collateral_category_id]`" x-model="item.collateral_category_id" class="form-input" required>
                                            <option value="">Pilih kategori</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="form-label" :for="`collateral_appraisal_${index}`">Taksiran (Rp)</label>
                                        <input type="number" step="1" min="0" :id="`collateral_appraisal_${index}`" :name="`collaterals[${index}][appraisal]`" x-model="item.appraisal" class="form-input">
                                    </div>
                                    <div :class="requiresKarat(item) ? 'sm:col-span-5' : 'sm:col-span-6'">
                                        <label class="form-label" :for="`collateral_description_${index}`">Uraian barang <span class="text-rose-500">*</span></label>
                                        <input :id="`collateral_description_${index}`" :name="`collaterals[${index}][description]`" x-model="item.description" placeholder="mis. 1 pcs kalung 21K, berat 8,51 / 8,21 gram" class="form-input" required>
                                    </div>
                                    <div x-show="requiresKarat(item)" x-cloak>
                                        <label class="form-label" :for="`collateral_karat_${index}`">Karat <span class="text-rose-500">*</span></label>
                                        <input type="number" min="1" max="24" :id="`collateral_karat_${index}`" :name="`collaterals[${index}][karat]`" x-model="item.karat" :required="requiresKarat(item)" class="form-input">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <p class="mt-3 text-xs text-slate-500"><span x-text="collaterals.length"></span> barang · jumlah taksiran per barang <span class="font-semibold" x-text="formatRupiah(totalAppraisal)"></span></p>
                </section>

                {{-- Transaksi --}}
                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">3. Data transaksi dan deviasi</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                            <label class="form-label" for="disbursement">Pencairan baru / UP (Rp) <span class="text-rose-500">*</span></label>
                            <input id="disbursement" type="number" step="1" min="0" name="disbursement" value="{{ old('disbursement', $submission->disbursement ? (int) $submission->disbursement : null) }}" class="form-input" required>
                            <p class="form-hint">Limit dihitung per transaksi gadai.</p>
                        </div>
                        <div>
                            <label class="form-label" for="total_outstanding">Total OS nasabah (Rp)</label>
                            <input id="total_outstanding" type="number" step="1" min="0" name="total_outstanding" value="{{ old('total_outstanding', $submission->total_outstanding ? (int) $submission->total_outstanding : null) }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="appraisal">Total taksiran (Rp)</label>
                            <input id="appraisal" type="number" step="1" min="0" name="appraisal" value="{{ old('appraisal', $submission->appraisal ? (int) $submission->appraisal : null) }}" class="form-input">
                            <p class="form-hint">Diinput sesuai formulir gadai. <span x-show="totalAppraisal > 0">Jumlah taksiran per barang: <span class="font-semibold" x-text="formatRupiah(totalAppraisal)"></span></span></p>
                        </div>
                        <div>
                            <label class="form-label" for="stle">STLE (Rp/gram)</label>
                            <input id="stle" type="number" step="1" min="0" name="stle" value="{{ old('stle', $submission->stle ? (int) $submission->stle : null) }}" class="form-input" :placeholder="evaluation?.normals?.stle ? 'Normal: ' + formatRupiah(evaluation.normals.stle) : ''">
                        </div>
                        <div>
                            <label class="form-label" for="ltv_requested">LTV yang diminta (%)</label>
                            <input id="ltv_requested" type="number" step="0.01" min="0" name="ltv_requested" value="{{ old('ltv_requested', $submission->ltv_requested) }}" class="form-input">
                            <p class="form-hint">LTV normal: <span class="font-semibold" x-text="formatPercent(evaluation?.normals?.ltv)"></span></p>
                        </div>
                        <div>
                            <label class="form-label" for="rate_requested">Rate sewa yang diminta (%)</label>
                            <input id="rate_requested" type="number" step="0.01" min="0" name="rate_requested" value="{{ old('rate_requested', $submission->rate_requested) }}" class="form-input">
                            <p class="form-hint">Rate normal: <span class="font-semibold" x-text="formatPercent(evaluation?.normals?.rate)"></span></p>
                        </div>
                    </div>
                </section>

                {{-- Fasilitas eksisting --}}
                <section class="card p-5 sm:p-6" x-show="transactionType === 'perpanjangan'" x-transition x-cloak>
                    <h2 class="text-base font-semibold text-slate-900">4. Data fasilitas eksisting (perpanjangan)</h2>
                    <p class="mt-1 text-xs text-slate-500">Diisi free text sesuai perhitungan cabang. Jika ada kewajiban pengurangan pokok, Surat Pernyataan Nasabah wajib dilampirkan.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (Submission::EXISTING_FACILITY_FIELDS as $key => $label)
                            <div>
                                <label class="form-label" for="facility_{{ $key }}">{{ $label }}</label>
                                <input id="facility_{{ $key }}" name="existing_facility[{{ $key }}]" value="{{ $facility[$key] ?? '' }}" class="form-input">
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Alasan --}}
                <section class="card p-5 sm:p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900">5. Alasan pengajuan</h2>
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
                                    <div><dt class="text-slate-500">LTV normal</dt><dd class="font-semibold" x-text="formatPercent(evaluation.normals.ltv)"></dd></div>
                                    <div><dt class="text-slate-500">Rate normal</dt><dd class="font-semibold" x-text="formatPercent(evaluation.normals.rate)"></dd></div>
                                </dl>

                                <template x-for="error in evaluation.errors">
                                    <p class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700" x-text="error"></p>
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
