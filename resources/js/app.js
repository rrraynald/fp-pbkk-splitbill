import * as bootstrap from 'bootstrap';
import { api } from './api';

// Dipakai helper ui.js untuk Modal dan Toast.
window.bootstrap = bootstrap;

document.getElementById('logoutButton')?.addEventListener('click', async () => {
    await api('POST', '/auth/logout').catch(() => {});
    location.href = '/login';
});

// Script per halaman dimuat sesuai <body data-page="...">.
const pages = import.meta.glob('./pages/*.js');
pages[`./pages/${document.body.dataset.page}.js`]?.();
