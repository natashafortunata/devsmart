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
    requiresKarat: false,
    reasons: config.reasons.length ? config.reasons : [''],
    evaluation: null,
    loading: false,
    timer: null,

    init() {
        this.updateKarat();
        this.evaluate();
    },

    updateKarat() {
        const select = this.$refs.category;
        const option = select?.options[select.selectedIndex];
        this.requiresKarat = option?.dataset.karat === '1';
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
        ['branch_id', 'product_id', 'collateral_category_id', 'disbursement', 'ltv_requested', 'rate_requested'].forEach((key) => {
            if (data.get(key)) {
                payload.append(key, data.get(key));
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
