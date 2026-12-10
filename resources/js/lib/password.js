/** Daftar syarat kata sandi baru (sama dengan aturan StrongPassword di server) beserta kekuatannya. */
export function usePasswordChecks({ current, password, confirmation, personalWords, minLength }) {
    const lower = password.toLowerCase();
    const checks = [
        { key: 'length', label: `Minimal ${minLength} karakter`, ok: password.length >= minLength },
        { key: 'letter', label: 'Mengandung huruf', ok: /\p{L}/u.test(password) },
        { key: 'upper', label: 'Mengandung minimal 1 huruf besar (A–Z)', ok: /\p{Lu}/u.test(password) },
        { key: 'number', label: 'Mengandung angka', ok: /\p{N}/u.test(password) },
        { key: 'symbol', label: 'Mengandung simbol (mis. ~ ! * @ , . /)', ok: /[^\p{L}\p{N}\s]/u.test(password) },
        { key: 'personal', label: 'Tidak memakai nama atau username', ok: password !== '' && !personalWords.some((word) => lower.includes(word)) },
        { key: 'different', label: 'Berbeda dari kata sandi saat ini', ok: password !== '' && password !== current },
        { key: 'match', label: 'Konfirmasi kata sandi sama', ok: confirmation !== '' && password === confirmation },
    ];
    const valid = current !== '' && checks.every((check) => check.ok);

    let strength = null;
    if (password !== '') {
        const required = checks.filter((check) => !['different', 'match'].includes(check.key));
        if (!required.every((check) => check.ok)) {
            strength = { label: 'Weak', level: 1, bar: 'bg-rose-500', text: 'text-rose-600' };
        } else if (password.length >= 12 && /\p{Lu}/u.test(password) && /\p{Ll}/u.test(password)) {
            strength = { label: 'Strong', level: 3, bar: 'bg-emerald-500', text: 'text-emerald-600' };
        } else {
            strength = { label: 'Medium', level: 2, bar: 'bg-amber-500', text: 'text-amber-600' };
        }
    }

    return { checks, valid, strength };
}
