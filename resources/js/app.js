import Alpine from 'alpinejs';
import SignaturePad from 'signature_pad';

const rupiah = new Intl.NumberFormat('id-ID');

window.formatRupiah = (value) => (value === null || value === undefined || value === '' ? '-' : 'Rp ' + rupiah.format(value));

/**
 * Modal tanda tangan: tanda tangan tersimpan di profil ('stored') atau digambar di layar ('draw', khusus pengaju),
 * lalu konfirmasi kata sandi.
 */
Alpine.data('signatureForm', (initialMode = 'stored') => ({
    open: false,
    mode: initialMode,
    pad: null,
    empty: true,

    show() {
        this.open = true;
        if (this.mode === 'draw') {
            this.$nextTick(() => this.initPad());
        }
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
    selectedDeviations: (config.selectedDeviations ?? []).map(String),
    deviationLabels: config.deviationLabels ?? {},
    reasons: config.reasons.length ? config.reasons : [''],
    collaterals: [],
    activeLoans: [],
    nextKey: 0,
    maxKarat: config.maxKarat,
    oneObligorLimit: Number(config.oneObligorLimit) || 0,
    branchId: config.branchId,
    ltvRequested: config.ltvRequested ?? '',
    evaluation: null,
    loading: false,
    timer: null,

    init() {
        const items = config.collaterals?.length ? config.collaterals : [this.blankCollateral()];
        this.collaterals = items.map((item) => this.withKey({ ...this.blankCollateral(), ...item }));
        this.activeLoans = (config.activeLoans ?? []).map((loan) => ({ ...this.blankActiveLoan(), ...loan, amount: String(loan.amount ?? '').replace(/\D/g, ''), key: this.nextKey++ }));
        this.evaluate();
    },

    blankActiveLoan() {
        return { disbursed_on: '', sbg_number: '', amount: '' };
    },

    /** Rincian pinjaman aktif nasabah untuk Deviasi One Obligor. */
    addActiveLoan() {
        this.activeLoans.push({ ...this.blankActiveLoan(), key: this.nextKey++ });
        this.$nextTick(() => {
            const inputs = this.$root.querySelectorAll('[data-active-loan-date]');
            inputs[inputs.length - 1]?.focus();
        });
    },

    removeActiveLoan(index) {
        this.activeLoans.splice(index, 1);
        this.queueEvaluate();
    },

    /** Nominal pinjaman aktif ditampilkan dengan pemisah ribuan, dikirim sebagai angka murni. */
    updateLoanAmount(loan, event) {
        loan.amount = event.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 15);
        event.target.value = loan.amount === '' ? '' : rupiah.format(Number(loan.amount));
    },

    formatNumber(value) {
        return value === '' || value === null || value === undefined ? '' : rupiah.format(Number(value));
    },

    get totalActiveLoans() {
        return this.activeLoans.reduce((sum, loan) => sum + (Number(loan.amount) || 0), 0);
    },

    /** Jenis deviasi yang dicentang pada checklist; isian deviasi hanya tampil untuk jenis yang dicentang. */
    isSelected(type) {
        return this.selectedDeviations.includes(type);
    },

    /** Perbedaan antara centangan pengaju dan hasil evaluasi master (sama dengan pemeriksaan saat simpan). */
    get selectionProblems() {
        if (this.selectedDeviations.length === 0) {
            return ['Pilih minimal satu jenis deviasi yang diajukan.'];
        }
        if (!this.evaluation || this.evaluation.errors.length > 0) {
            return [];
        }
        const detected = Object.keys(this.evaluation.deviations);
        const problems = [];
        Object.entries(this.deviationLabels).forEach(([type, label]) => {
            if (this.isSelected(type) && !detected.includes(type)) {
                problems.push(`Deviasi ${label} dicentang, tetapi nilai yang diajukan masih dalam batas normal.`);
            } else if (detected.includes(type) && !this.isSelected(type)) {
                problems.push(`Nilai yang diajukan melewati batas normal ${label}. Centang ${label} pada jenis deviasi.`);
            }
        });
        return problems;
    },

    get isOneObligor() {
        return this.oneObligorLimit > 0 && this.totalActiveLoans > this.oneObligorLimit;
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
        this.applyCategoryKarat(item);
        return item;
    },

    /** Kategori logam mulia (LM) karatasenya tetap 24 karat. */
    isPreciousMetal(item) {
        return (config.preciousMetalCategoryIds ?? []).includes(String(item.collateral_category_id));
    },

    applyCategoryKarat(item) {
        if (this.isPreciousMetal(item)) {
            item.karat = config.preciousMetalKarat;
            item.max_karat = config.preciousMetalKarat;
        }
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

    /** LTV dasar Maksimal Pembiayaan: LTV yang diajukan bila Deviasi LTV dicentang dan diisi, selain itu default LTV. */
    get financingLtv() {
        const requested = Number(this.ltvRequested);
        if (this.isSelected('ltv') && requested > 0) {
            return requested;
        }
        return Number(this.evaluation?.normals?.ltv) || null;
    },

    get financingLtvIsDefault() {
        return !(this.isSelected('ltv') && Number(this.ltvRequested) > 0);
    },

    /** Maksimal Pembiayaan = total taksiran x LTV. */
    get maxFinancing() {
        if (!this.totalAppraisal || !this.financingLtv) {
            return null;
        }
        return Math.round((this.totalAppraisal * this.financingLtv) / 100);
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
        ['branch_id', 'product_id', 'disbursement', 'ltv_requested', 'rate_requested', 'admin_fee_requested'].forEach((key) => {
            if (data.get(key)) {
                payload.append(key, data.get(key));
            }
        });
        this.collaterals.forEach((item) => {
            if (item.collateral_category_id) {
                payload.append('collateral_category_ids[]', item.collateral_category_id);
            }
        });
        if (this.isSelected('one_obligor') && this.totalActiveLoans > 0) {
            payload.append('active_loans_total', String(this.totalActiveLoans));
        }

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
 * Modal yang memuat isinya saat dibuka, agar halaman daftar tetap ringan.
 */
Alpine.data('lazyModal', () => ({
    open: false,
    loading: false,
    error: null,
    title: '',

    async show(url, title) {
        const body = this.$refs.body;
        this.title = title;
        this.error = null;
        this.loading = true;
        this.open = true;
        body.innerHTML = '';

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.redirected && new URL(response.url).pathname === '/login') {
                this.error = 'Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.';
                return;
            }
            if (!response.ok) {
                throw new Error(response.statusText);
            }
            // Alpine otomatis menginisialisasi HTML baru di dalam komponen ini.
            body.innerHTML = await response.text();
            this.$nextTick(() => body.querySelector('input:not([type=hidden]), select')?.focus());
        } catch (error) {
            this.error = 'Formulir gagal dimuat. Periksa koneksi lalu coba lagi.';
        } finally {
            this.loading = false;
        }
    },

    close() {
        this.open = false;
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
/**
 * Ubah kata sandi: tampil/sembunyikan isian, indikator kekuatan (Weak/Medium/Strong), dan validasi langsung
 * saat mengetik. Kriterianya sama dengan aturan server (App\Rules\StrongPassword).
 */
Alpine.data('passwordForm', (personalWords = [], minLength = 8) => ({
    current: '',
    password: '',
    confirmation: '',
    show: { current: false, password: false, confirmation: false },
    touchedConfirmation: false,

    get checks() {
        const lower = this.password.toLowerCase();

        return [
            { key: 'length', label: `Minimal ${minLength} karakter`, ok: this.password.length >= minLength },
            { key: 'letter', label: 'Mengandung huruf', ok: /\p{L}/u.test(this.password) },
            { key: 'upper', label: 'Mengandung minimal 1 huruf besar (A–Z)', ok: /\p{Lu}/u.test(this.password) },
            { key: 'number', label: 'Mengandung angka', ok: /\p{N}/u.test(this.password) },
            { key: 'symbol', label: 'Mengandung simbol (mis. ~ ! * @ , . /)', ok: /[^\p{L}\p{N}\s]/u.test(this.password) },
            { key: 'personal', label: 'Tidak memakai nama atau username', ok: this.password !== '' && !personalWords.some((word) => lower.includes(word)) },
            { key: 'different', label: 'Berbeda dari kata sandi saat ini', ok: this.password !== '' && this.password !== this.current },
            { key: 'match', label: 'Konfirmasi kata sandi sama', ok: this.confirmation !== '' && this.password === this.confirmation },
        ];
    },

    get valid() {
        return this.current !== '' && this.checks.every((check) => check.ok);
    },

    /** Weak: belum memenuhi kriteria; Medium: memenuhi kriteria; Strong: ditambah ≥ 12 karakter dan memuat huruf kecil. */
    get strength() {
        if (this.password === '') {
            return null;
        }
        const required = this.checks.filter((check) => !['different', 'match'].includes(check.key));
        if (!required.every((check) => check.ok)) {
            return { label: 'Weak', level: 1, bar: 'bg-rose-500', text: 'text-rose-600' };
        }
        if (this.password.length >= 12 && /\p{Lu}/u.test(this.password) && /\p{Ll}/u.test(this.password)) {
            return { label: 'Strong', level: 3, bar: 'bg-emerald-500', text: 'text-emerald-600' };
        }

        return { label: 'Medium', level: 2, bar: 'bg-amber-500', text: 'text-amber-600' };
    },

    submit(event) {
        this.touchedConfirmation = true;
        if (!this.valid) {
            event.preventDefault();
        }
    },
}));

/**
 * Unggah lampiran: setiap berkas maks. maxFileBytes (10 MB) dan total satu kali unggah maks. maxTotalBytes
 * (batas server). Dicek di browser agar pengguna tidak menunggu unggahan yang pasti ditolak.
 */
Alpine.data('dropzone', (maxFileBytes = 10 * 1024 * 1024, maxTotalBytes = Infinity) => ({
    dragging: false,
    files: [],
    error: '',

    pick(event) {
        this.check(event.target.files);
    },

    drop(event) {
        this.dragging = false;
        this.$refs.input.files = event.dataTransfer.files;
        this.check(event.dataTransfer.files);
    },

    check(fileList) {
        const files = Array.from(fileList);
        const megabytes = (bytes) => Math.floor(bytes / 1024 / 1024);
        const tooBig = files.filter((file) => file.size > maxFileBytes).map((file) => file.name);
        const total = files.reduce((sum, file) => sum + file.size, 0);

        this.files = files.map((file) => file.name);
        this.error = '';
        if (tooBig.length > 0) {
            this.error = `Melebihi ${megabytes(maxFileBytes)} MB: ${tooBig.join(', ')}. Perkecil atau pilih berkas lain.`;
        } else if (total > maxTotalBytes) {
            this.error = `Total ${megabytes(total)} MB melebihi batas satu kali unggah (${megabytes(maxTotalBytes)} MB). Unggah berkas secara bertahap.`;
        }
    },

    submit(event) {
        if (this.error !== '') {
            event.preventDefault();
        }
    },
}));

/**
 * Umpan balik saat berpindah halaman atau mengirim formulir: bilah progres di atas layar dan tombol simpan
 * berubah menjadi "Memproses…" agar tidak ditekan dua kali. Formulir dapat menolak dengan data-no-busy.
 */
const pageProgress = {
    timer: null,

    start() {
        const bar = document.getElementById('page-progress');
        if (!bar) {
            return;
        }
        bar.classList.add('is-loading');
        clearTimeout(this.timer);
        // Unduhan file tidak meninggalkan halaman; sembunyikan lagi bila halaman tidak berganti.
        this.timer = setTimeout(() => this.stop(), 8000);
    },

    stop() {
        document.getElementById('page-progress')?.classList.remove('is-loading');
        document.querySelectorAll('[data-busy-label]').forEach((button) => {
            button.innerHTML = button.dataset.busyLabel;
            button.disabled = false;
            delete button.dataset.busyLabel;
        });
    },
};

/**
 * Batas waktu sesi idle (Pengaturan Sistem): peringatan hitung mundur, lalu keluar otomatis ke halaman login.
 * Aktivitas dibagikan antar-tab lewat localStorage agar tab yang tidak dipakai tidak mengeluarkan tab yang aktif.
 * Selama pengguna aktif, heartbeat memberi tahu server agar pemeriksaan cadangan di server tidak menganggapnya idle.
 */
const IDLE_ACTIVITY_KEY = 'smart-last-activity';
const IDLE_EVENTS = ['mousemove', 'mousedown', 'pointerdown', 'keydown', 'wheel', 'scroll', 'touchstart'];

Alpine.data('idleTimeout', (config) => ({
    warning: false,
    remaining: 0,
    lastActivity: Date.now(),
    lastHeartbeat: Date.now(),
    lastEvent: 0,
    expired: false,
    timer: null,
    deviceTimer: null,

    init() {
        this.share(this.lastActivity);

        const onActivity = () => {
            const now = Date.now();
            // Gerakan mouse terjadi puluhan kali per detik; cukup diproses sekali per detik.
            if (now - this.lastEvent >= 1000) {
                this.lastEvent = now;
                this.activity();
            }
        };
        IDLE_EVENTS.forEach((type) => document.addEventListener(type, onActivity, { capture: true, passive: true }));
        window.addEventListener('storage', (event) => {
            if (event.key === IDLE_ACTIVITY_KEY) {
                this.check();
            }
        });
        document.addEventListener('visibilitychange', () => {
            this.check();
            this.checkDevice();
        });

        this.timer = setInterval(() => this.check(), 1000);
        this.deviceTimer = setInterval(() => this.checkDevice(), config.deviceCheckSeconds * 1000);
    },

    get warningSeconds() {
        return Math.min(60, Math.floor(config.timeoutSeconds / 2));
    },

    activity() {
        if (this.expired) {
            return;
        }
        this.lastActivity = Date.now();
        this.share(this.lastActivity);
        this.warning = false;
        if (this.lastActivity - this.lastHeartbeat >= config.heartbeatSeconds * 1000) {
            this.heartbeat();
        }
    },

    share(timestamp) {
        try {
            localStorage.setItem(IDLE_ACTIVITY_KEY, String(timestamp));
        } catch (error) {
            // localStorage tidak tersedia (mode privat tertentu): cukup hitung per tab.
        }
    },

    sharedLastActivity() {
        let shared = 0;
        try {
            shared = Number(localStorage.getItem(IDLE_ACTIVITY_KEY)) || 0;
        } catch (error) {
            shared = 0;
        }
        return Math.max(this.lastActivity, shared);
    },

    check() {
        if (this.expired) {
            return;
        }
        const remainingMs = config.timeoutSeconds * 1000 - (Date.now() - this.sharedLastActivity());
        if (remainingMs <= 0) {
            this.expire();
            return;
        }
        this.remaining = Math.ceil(remainingMs / 1000);
        this.warning = this.remaining <= this.warningSeconds;
    },

    async heartbeat() {
        this.lastHeartbeat = Date.now();
        try {
            const response = await fetch(config.heartbeatUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': config.csrf, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.status === 401 || response.status === 419) {
                if (await this.leaveIfReplaced(response)) {
                    return;
                }
                this.expire();
            }
        } catch (error) {
            // Koneksi terputus sesaat: coba lagi pada aktivitas berikutnya.
            this.lastHeartbeat = 0;
        }
    },

    stay() {
        this.activity();
        this.heartbeat();
    },

    /**
     * Satu akun satu perangkat: bila akun sudah masuk di perangkat lain, server menjawab 401 dengan
     * reason "other_device" dan halaman login menampilkan popupnya. Tidak dihitung sebagai aktivitas.
     */
    async checkDevice() {
        if (this.expired || document.visibilityState === 'hidden') {
            return;
        }
        try {
            const response = await fetch(config.deviceUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.status === 401) {
                await this.leaveIfReplaced(response);
            }
        } catch (error) {
            // Koneksi terputus sesaat: coba lagi pada pemeriksaan berikutnya.
        }
    },

    async leaveIfReplaced(response) {
        const data = await response.json().catch(() => ({}));
        if (data.reason !== 'other_device' || !data.redirect) {
            return false;
        }
        this.expired = true;
        this.warning = false;
        clearInterval(this.timer);
        clearInterval(this.deviceTimer);
        pageProgress.start();
        window.location.href = data.redirect;
        return true;
    },

    expire() {
        this.expired = true;
        this.warning = false;
        clearInterval(this.timer);
        pageProgress.start();
        window.location.href = config.expiredUrl;
    },
}));

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }
    const url = new URL(link.href, window.location.href);
    const samePage = url.pathname === window.location.pathname && url.search === window.location.search && url.hash;
    if (url.origin !== window.location.origin || link.target === '_blank' || link.hasAttribute('download') || samePage) {
        return;
    }
    pageProgress.start();
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.target === '_blank' || form.hasAttribute('data-no-busy')) {
        return;
    }
    pageProgress.start();

    const button = event.submitter ?? form.querySelector('button:not([type=button]), [type=submit]');
    if (button && !button.dataset.busyLabel && button.tagName === 'BUTTON') {
        // Tunda agar nilai tombol tetap ikut terkirim sebelum dinonaktifkan.
        setTimeout(() => {
            button.dataset.busyLabel = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner spinner-sm"></span> Memproses…';
        }, 0);
    }
});

window.addEventListener('pageshow', () => pageProgress.stop());

window.Alpine = Alpine;
Alpine.start();
