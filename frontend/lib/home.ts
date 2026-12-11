import { api } from './api';

/** "/" adalah halaman depan publik; setelah login user masuk ke homepage dulu, baru dashboard. */
export async function goHome() {
  await api('GET', '/auth/me');
  location.replace('/home');
}
