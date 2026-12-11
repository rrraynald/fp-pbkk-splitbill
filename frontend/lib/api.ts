// Wrapper fetch untuk /api/v1 dengan session Sanctum (cookie) dan header X-XSRF-TOKEN.
const MESSAGES: Record<number, string> = {
  403: 'You do not have access.',
  404: 'Not found.',
  419: 'Your session expired. Reload the page.',
  429: 'Too many attempts. Try again later.',
};

export class ApiError extends Error {
  constructor(message: string, public status: number, public errors: Record<string, string[]> = {}) {
    super(message);
  }
}

function xsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
  return match ? decodeURIComponent(match[1]) : '';
}

export async function api<T = any>(method: string, path: string, body?: unknown): Promise<T> {
  let res: Response;
  try {
    res = await fetch(`/api/v1${path}`, {
      method,
      credentials: 'same-origin',
      redirect: 'manual',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
      body: body === undefined ? undefined : JSON.stringify(body),
    });
  } catch {
    throw new ApiError('Could not reach the server.', 0);
  }
  // Laravel me-redirect login/register jika sesi sudah aktif. Alamat tujuannya alamat internal Docker,
  // jadi jangan diikuti: pindah ke beranda saja.
  if (res.type === 'opaqueredirect') {
    location.href = '/login'; // halaman login meneruskan ke dashboard
    return new Promise<T>(() => {});
  }
  const data = res.status === 204 ? null : await res.json().catch(() => null);
  if (res.status === 401 && !['/login', '/register'].includes(location.pathname)) location.href = '/login';
  if (!res.ok) throw new ApiError(data?.message || MESSAGES[res.status] || 'Something went wrong. Try again.', res.status, data?.errors);
  return data as T;
}

/** Query string tanpa parameter kosong. */
export function query(params: Record<string, unknown>) {
  const entries = Object.entries(params).filter(([, v]) => v !== '' && v != null).map(([k, v]) => [k, String(v)]);
  return new URLSearchParams(entries).toString();
}

/** Dipanggil sebelum register/login agar cookie XSRF-TOKEN tersedia. */
export const csrfCookie = () => fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
