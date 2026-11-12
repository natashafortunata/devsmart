import Alpine from 'alpinejs';
import SignaturePad from 'signature_pad';

const rupiah = new Intl.NumberFormat('id-ID');

window.formatRupiah = (value) => (value === null || value === undefined || value === '' ? '-' : 'Rp ' + rupiah.format(value));

/**
 * Modal tanda tangan: gambar di layar atau unggah gambar, lalu konfirmasi kata sandi.
 */
Alpine.data('signatureForm', () => ({
    open: false,
    mode: 'draw',
    pad: null,
    empty: true,
    preview: null,

    show() {
        this.open = true;
        this.$nextTick(() => this.initPad());
    },

    initPad() {
        const canvas = this.$refs.canvas;
        if (!canvas) {
            return;
        }
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        this.pad = new SignaturePad(canvas, { penColor: '#1b2d78', backgroundColor: 'rgba(0,0,0,0)' });
        this.pad.addEventListener('endStroke', () => {
            this.empty = this.pad.isEmpty();
        });
        this.empty = true;
    },

    clear() {
        this.pad?.clear();
        this.empty = true;
    },

    pickFile(event) {
        const file = event.target.files[0];
        this.preview = file ? URL.createObjectURL(file) : null;
    },

    submit(event) {
        if (this.mode === 'draw') {
            if (!this.pad || this.pad.isEmpty()) {
                event.preventDefault();
                alert('Tanda tangan masih kosong. Gambar tanda tangan terlebih dahulu.');
                return;
            }
            this.$refs.signatureData.value = this.pad.toDataURL('image/png');
        } else {
            this.$refs.signatureData.value = '';
        }
    },
}));

/**
 * Form pengajuan: evaluasi deviasi langsung dari Master Pinjaman, Master Sewa, dan Master LTV.
 */
Alpine.data('submissionForm', (config) => ({
    transactionType: config.transactionType,
    reasons: config.reasons.length ? config.reasons : [''],
    collaterals: [],
    nextKey: 0,
    maxKarat: config.maxKarat,
    branchId: config.branchId,
    evaluation: null,
    loading: false,
    timer: null,

    init() {
        const items = config.collaterals?.length ? config.collaterals : [this.blankCollateral()];
        this.collaterals = items.map((item) => this.withKey({ ...this.blankCollateral(), ...item }));
        this.evaluate();
    },

    blankCollateral() {
        return { collateral_category_id: '', description: '', quantity: 1, unit: 'pcs', karat: '', max_karat: config.maxKarat, gross_weight: '', net_weight: '' };
    },

    /** STLE normal perusahaan cabang terpilih (Master STLE). */
    get stle() {
        return Number(config.stleByBranch?.[this.branchId] ?? Object.values(config.stleByBranch ?? {})[0] ?? 0) || null;
    },

    /** Taksiran = (karat / karat maksimal) x STLE x berat bersih. */
    appraisal(item) {
        const karat = Number(item.karat);
        const maxKarat = Number(item.max_karat) || this.maxKarat;
        const weight = Number(item.net_weight);
        if (!this.stle || !karat || !weight) {
            return null;
        }
        return Math.round((karat / maxKarat) * this.stle * weight * 100) / 100;
    },

    appraisalFormula(item) {
        const maxKarat = Number(item.max_karat) || this.maxKarat;
        return `${item.karat || '?'}/${maxKarat} × ${this.stle ? formatRupiah(this.stle) : 'STLE'} × ${item.net_weight || '?'} gr`;
    },

    withKey(item) {
        item.key = this.nextKey++;
        item.collateral_category_id = item.collateral_category_id === null ? '' : String(item.collateral_category_id);
        return item;
    },

    /** Barang jaminan bisa lebih dari satu dalam satu SBG. */
    addCollateral() {
        this.collaterals.push(this.withKey(this.blankCollateral()));
        this.$nextTick(() => {
            const selects = this.$root.querySelectorAll('[data-collateral-category]');
            selects[selects.length - 1]?.focus();
        });
    },

    removeCollateral(index) {
        if (this.collaterals.length > 1) {
            this.collaterals.splice(index, 1);
            this.queueEvaluate();
        }
    },

    get totalAppraisal() {
        return Math.round(this.collaterals.reduce((sum, item) => sum + (this.appraisal(item) || 0), 0) * 100) / 100;
    },

    addReason() {
        this.reasons.push('');
        this.$nextTick(() => {
            const inputs = this.$root.querySelectorAll('[data-reason]');
            inputs[inputs.length - 1]?.focus();
        });
    },

    removeReason(index) {
        this.reasons.splice(index, 1);
        if (this.reasons.length === 0) {
            this.reasons.push('');
        }
    },

    queueEvaluate() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.evaluate(), 350);
    },

    async evaluate() {
        const form = this.$root.closest('form') ?? this.$root;
        const data = new FormData(form);
        const payload = new URLSearchParams();
        ['branch_id', 'product_id', 'disbursement', 'ltv_requested', 'rate_requested'].forEach((key) => {
            if (data.get(key)) {
                payload.append(key, data.get(key));
            }
        });
        this.collaterals.forEach((item) => {
            if (item.collateral_category_id) {
                payload.append('collateral_category_ids[]', item.collateral_category_id);
            }
        });

        this.loading = true;
        try {
            const response = await fetch(config.evaluateUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': config.csrf, Accept: 'application/json' },
                body: payload,
            });
            this.evaluation = response.ok ? await response.json() : null;
        } finally {
            this.loading = false;
        }
    },

    formatPercent(value) {
        return value === null || value === undefined ? '-' : Number(value).toFixed(2).replace('.', ',') + '%';
    },
}));

/**
 * Input rupiah: tampil dengan pemisah ribuan (41.160.000), dikirim sebagai angka murni (41160000).
 */
Alpine.data('rupiahInput', (initial) => ({
    raw: initial ?? '',

    get display() {
        return this.raw === '' ? '' : rupiah.format(Number(this.raw));
    },

    update(event) {
        const input = event.target;
        const digitsBeforeCaret = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D/g, '').length;
        this.raw = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 15);
        input.value = this.display;

        // Kursor tetap setelah digit yang sama walaupun titik ribuan bertambah atau berkurang.
        let position = 0;
        for (let seen = 0; position < input.value.length && seen < digitsBeforeCaret; position++) {
            if (/\d/.test(input.value[position])) {
                seen++;
            }
        }
        input.setSelectionRange(position, position);
    },
}));

/**
 * Hari, tanggal, dan jam sistem di header. Mengikuti jam server (bukan jam perangkat) dan zona waktu aplikasi.
 */
Alpine.data('systemClock', (serverIso, timeZone) => ({
    offset: new Date(serverIso).getTime() - Date.now(),
    date: '',
    time: '',
    timer: null,

    init() {
        const dateFormat = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric', timeZone });
        const timeFormat = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone });
        const tick = () => {
            const now = new Date(Date.now() + this.offset);
            this.date = dateFormat.format(now);
            this.time = timeFormat.format(now).replace(/:/g, '.');
        };
        tick();
        this.timer = setInterval(tick, 1000);
    },

    destroy() {
        clearInterval(this.timer);
    },
}));

/**
 * Tombol mode terang / gelap; pilihan disimpan di perangkat pengguna.
 */
Alpine.data('themeToggle', () => ({
    dark: document.documentElement.classList.contains('dark'),

    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('smart-theme', this.dark ? 'dark' : 'light');
        } catch (error) {
            // Penyimpanan diblokir: mode tetap berlaku sampai halaman dimuat ulang.
        }
    },
}));

/**
 * Area unggah lampiran dengan drag & drop.
 */
Alpine.data('dropzone', () => ({
    dragging: false,
    files: [],

    pick(event) {
        this.files = Array.from(event.target.files).map((file) => file.name);
    },

    drop(event) {
        this.dragging = false;
        this.$refs.input.files = event.dataTransfer.files;
        this.files = Array.from(event.dataTransfer.files).map((file) => file.name);
    },
}));

window.Alpine = Alpine;
Alpine.start();
