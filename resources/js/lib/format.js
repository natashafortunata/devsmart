const rupiahNumber = new Intl.NumberFormat('id-ID');

/** Angka dengan pemisah ribuan Indonesia, mis. 41.160.000. */
export const formatNumber = (value) => (value === '' || value === null || value === undefined ? '' : rupiahNumber.format(Number(value)));

/** Rupiah untuk tampilan, mis. "Rp 41.160.000"; kosong menjadi "-". */
export const formatRupiah = (value) => (value === null || value === undefined || value === '' ? '-' : 'Rp ' + rupiahNumber.format(value));

/** Persen dengan dua desimal dan koma, mis. "92,50%". */
export const formatPercent = (value) => (value === null || value === undefined ? '-' : Number(value).toFixed(2).replace('.', ',') + '%');

/** Hanya digit, tanpa nol di depan, maks. 15 digit (nilai rupiah yang dikirim ke server). */
export const digitsOnly = (value) => String(value ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 15);

/**
 * Header CSRF untuk fetch manual (heartbeat, evaluasi deviasi). Memakai cookie XSRF-TOKEN yang selalu terbaru,
 * karena token di <meta> hanya diisi saat halaman pertama kali dimuat (berubah setelah login).
 */
export const csrfHeaders = () => {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
    if (cookie) {
        return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) };
    }
    return { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' };
};

/** Gabungkan kelas CSS, abaikan nilai kosong. */
export const cx = (...classes) => classes.filter(Boolean).join(' ');
