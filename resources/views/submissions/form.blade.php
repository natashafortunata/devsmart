@php
    use App\Models\Submission;
    $isEdit = $submission->exists;
    $facility = old('existing_facility', $submission->existing_facility ?? []);
    $reasons = old('reasons', $submission->reasons ?: ['']);
@endphp
<x-layouts.app :title="$isEdit ? 'Ubah pengajuan' : 'Buat pengajuan deviasi'" subtitle="Nilai diinput sesuai formulir gadai; sistem hanya membandingkan dengan master deviasi">
    <form method="POST" action="{{ $isEdit ? route('submissions.update', $submission) : route('submissions.store') }}"
          x-data="submissionForm({
              transactionType: @js(old('transaction_type', $submission->transaction_type)),
              reasons: @js(array_values($reasons)),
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
                        @if ($branches->count() > 1 || auth()->user()->role === \App\Enums\Role::AreaManager)
                            <div class="sm:col-span-2">
                                <label class="form-label" for="branch_id">Cabang</label>
                                <select id="branch_id" name="branch_id" class="form-input" @disabled($isEdit)>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected(old('branch_id', $submission->branch_id) == $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                <p class="form-hint">Area Manager mengajukan atas nama cabang saat Kepala Cabang berhalangan; level Area Manager lalu disetujui GM.</p>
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

                {{-- Transaksi --}}
                <section class="card p-5 sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">2. Data transaksi dan deviasi</h2>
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
                            <label class="form-label" for="collateral_category_id">Kategori barang jaminan <span class="text-rose-500">*</span></label>
                            <select id="collateral_category_id" name="collateral_category_id" class="form-input" x-ref="category" @change="updateKarat()" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" data-karat="{{ $category->requires_karat ? 1 : 0 }}" @selected(old('collateral_category_id', $submission->collateral_category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2" :class="requiresKarat ? '' : 'sm:col-span-2'">
                            <label class="form-label" for="collateral_description">Barang jaminan <span class="text-rose-500">*</span></label>
                            <input id="collateral_description" name="collateral_description" value="{{ old('collateral_description', $submission->collateral_description) }}" placeholder="mis. 1 pcs kalung 21K, berat 8,51 / 8,21 gram" class="form-input" required>
                        </div>
                        <div x-show="requiresKarat" x-cloak>
                            <label class="form-label" for="karat">Karat</label>
                            <input id="karat" type="number" min="1" max="24" name="karat" value="{{ old('karat', $submission->karat) }}" class="form-input">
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
                            <label class="form-label" for="appraisal">Taksiran (Rp)</label>
                            <input id="appraisal" type="number" step="1" min="0" name="appraisal" value="{{ old('appraisal', $submission->appraisal ? (int) $submission->appraisal : null) }}" class="form-input">
                            <p class="form-hint">Diinput sesuai formulir gadai; tidak dihitung sistem.</p>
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
                    <h2 class="text-base font-semibold text-slate-900">3. Data fasilitas eksisting (perpanjangan)</h2>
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
                        <h2 class="text-base font-semibold text-slate-900">4. Alasan pengajuan</h2>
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
                            <p class="text-slate-500">Pilih produk, kategori, dan isi nilai transaksi untuk melihat deviasi.</p>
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
                                    <p class="mt-1">
                                        Area Manager
                                        <span x-show="evaluation.reaches_direktur_utama"> → Direktur PT</span>
                                        <span x-show="['gm','gm_direktur_utama','direktur_utama','direktur_utama_keuangan'].includes(evaluation.level)"> → GM Sales &amp; Distribution</span>
                                        <span x-show="evaluation.reaches_direktur_utama"> → Direktur Utama</span>
                                        <span x-show="evaluation.level === 'direktur_utama_keuangan'"> &amp; Direktur Keuangan</span>
                                    </p>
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
