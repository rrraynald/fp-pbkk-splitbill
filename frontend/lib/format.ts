const rupiah = new Intl.NumberFormat('id-ID');

export const money = (n: number) => `${n < 0 ? '-' : ''}Rp${rupiah.format(Math.abs(n))}`;
/** 2026-12-03 -> 03/12/2026 */
export const date = (ymd: string) => ymd.split('-').reverse().join('/');
export const today = () => new Date().toLocaleDateString('en-CA');
export const monthStart = () => `${today().slice(0, 8)}01`;
export const SPLIT_LABELS: Record<string, string> = { equal: 'Equally', exact: 'Exact amounts', percentage: 'Percentage' };
