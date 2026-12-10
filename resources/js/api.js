// Wrapper fetch untuk /api/v1 dengan session Sanctum (cookie) dan header X-XSRF-TOKEN.
const MESSAGES = {
    403: 'Anda tidak punya akses.',
    404: 'Data tidak ditemukan.',
    419: 'Sesi habis, muat ulang halaman.',
    429: 'Terlalu banyak percobaan, coba lagi nanti.',
};

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export async function api(method, path, body) {
    let res;
    try {
        res = await fetch(`/api/v1${path}`, {
            method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch {
        throw Object.assign(new Error('Tidak dapat terhubung ke server.'), { status: 0, errors: {} });
    }

    const data = res.status === 204 ? null : await res.json().catch(() => null);
    if (res.status === 401 && !path.startsWith('/auth/login')) {
        location.href = '/login';
    }
    if (!res.ok) {
        const message = data?.message || MESSAGES[res.status] || 'Terjadi kesalahan, coba lagi.';
        throw Object.assign(new Error(message), { status: res.status, errors: data?.errors || {} });
    }
    return data;
}

export const get = (path, params) => api('GET', params ? `${path}?${query(params)}` : path);

/** Dipanggil sebelum register/login agar cookie XSRF-TOKEN tersedia. */
export const csrfCookie = () => fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });

/** Query string tanpa parameter kosong. */
export function query(params) {
    return new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString();
}
