// Demo statis SMART: tidak ada server. Permintaan latar belakang dijawab palsu dan formulir tidak dikirim.
(() => {
    const realFetch = window.fetch.bind(window);
    window.fetch = (input, init) => {
        const url = new URL(typeof input === 'string' ? input : input.url, window.location.href);
        if (url.origin === window.location.origin && !url.pathname.endsWith('.html') && !url.pathname.includes('/assets/')) {
            // Cek sesi selalu aktif; perhitungan server (POST) tidak tersedia; formulir popup diganti pesan demo.
            if (/sesi/.test(url.pathname)) {
                return Promise.resolve(new Response(JSON.stringify({ active: true }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
            }
            if (init && init.method && init.method.toUpperCase() !== 'GET') {
                return Promise.resolve(new Response('', { status: 503 }));
            }
            return Promise.resolve(new Response('<p class="px-6 py-8 text-center text-sm text-slate-500">Formulir ini tidak tersedia di demo.</p>', { status: 200, headers: { 'Content-Type': 'text/html' } }));
        }
        return realFetch(input, init);
    };

    const toast = (message) => {
        const box = document.createElement('div');
        box.textContent = message;
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;background:#18355d;color:#fff;padding:12px 18px;border-radius:14px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);max-width:90vw;text-align:center';
        document.body.appendChild(box);
        setTimeout(() => box.remove(), 3200);
    };

    document.addEventListener('submit', (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
        toast('Ini demo SMART: data tidak disimpan.');
    }, true);
})();