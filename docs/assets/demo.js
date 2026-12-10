// Demo statis SMART: tidak ada server. Perpindahan halaman diarahkan ke berkas HTML demo,
// penyimpanan diganti pesan demo, dan permintaan latar belakang dijawab palsu.
(() => {
    const files = (window.SMART_DEMO && window.SMART_DEMO.files) || {};
    const here = (name) => new URL(name, window.location.href).href;

    const toast = (message) => {
        const box = document.createElement('div');
        box.textContent = message;
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;background:#18355d;color:#fff;padding:12px 18px;border-radius:14px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);max-width:90vw;text-align:center';
        document.body.appendChild(box);
        setTimeout(() => box.remove(), 3200);
    };

    // Path aplikasi (mis. /pengajuan) dari alamat yang ditulis langsung di komponen; folder situs (mis. /devsmart/) dilewati.
    const appPath = (url) => {
        const folder = new URL('.', window.location.href).pathname;
        let path = url.pathname;
        if (path.startsWith(folder)) {
            path = '/' + path.slice(folder.length);
        }
        return path.length > 1 ? path.replace(/\/$/, '') : '/';
    };

    const target = (href) => {
        const url = new URL(href, window.location.href);
        if (url.origin !== window.location.origin || /\.(html|json)$/.test(url.pathname)) {
            return url.href;
        }
        const path = appPath(url);
        if (path === '/logout' || path.startsWith('/sesi/')) {
            return here('index.html');
        }
        return here(files[path] || 'tidak-tersedia.html');
    };

    const go = (href, hasQuery) => {
        const next = target(href);
        if (hasQuery && next.split('#')[0] === window.location.href.split('#')[0]) {
            toast('Ini demo SMART: pencarian dan filter tidak tersedia.');
            return;
        }
        window.location.href = next;
    };

    // Setiap kunjungan Inertia dibatalkan: GET membuka berkas demo, selain itu tidak menyimpan apa pun.
    document.addEventListener('inertia:before', (event) => {
        event.preventDefault();
        const visit = event.detail.visit;
        const url = new URL(String(visit.url.href || visit.url), window.location.href);
        if (String(visit.method || 'get').toLowerCase() === 'get') {
            go(url.href, url.search.length > 1);
            return;
        }
        if (appPath(url) === '/logout') {
            window.location.href = here('index.html');
            return;
        }
        toast('Ini demo SMART: data tidak disimpan.');
    });

    // Tautan biasa dengan path absolut (mis. href="/profil") diarahkan ke berkas demo.
    document.addEventListener('click', (event) => {
        const link = event.target.closest && event.target.closest('a[href^="/"]');
        if (link && !event.defaultPrevented && event.button === 0 && !event.metaKey && !event.ctrlKey) {
            event.preventDefault();
            event.stopPropagation();
            go(link.getAttribute('href'), link.getAttribute('href').includes('?'));
        }
    }, true);

    const realFetch = window.fetch.bind(window);
    window.fetch = (input, init) => {
        const url = new URL(typeof input === 'string' ? input : input.url, window.location.href);
        if (url.origin === window.location.origin && !/\.(html|json|js|css)$/.test(url.pathname)) {
            // Cek sesi dan perangkat selalu aktif; perhitungan server (POST) tidak tersedia di demo.
            if (/sesi/.test(url.pathname)) {
                return Promise.resolve(new Response(JSON.stringify({ active: true }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
            }
            return Promise.resolve(new Response('', { status: 503 }));
        }
        return realFetch(input, init);
    };
})();