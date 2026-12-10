import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

createInertiaApp({
    title: (title) => (title ? `${title} · SMART` : 'SMART'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx');
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`Halaman React tidak ditemukan: ${name}`);
        }
        return page();
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    // Bilah progres di atas layar saat berpindah halaman atau mengirim formulir (warna emas SMART).
    progress: { color: '#b08934', delay: 150 },
});
