import Link from 'next/link';
import { ReceiptIcon } from './Brand';

const item = 'rounded-full px-2.5 py-2 text-sm font-medium whitespace-nowrap text-white/90 transition hover:text-white hover:bg-white/10 sm:px-4';
const Dot = () => <span aria-hidden="true" className="hidden size-[3px] rounded-full bg-white/40 sm:block" />;

/** Pil navigasi di tengah dengan logo di porosnya. */
export default function SiteNav() {
  return (
    <header className="fixed inset-x-0 top-4 z-40 flex justify-center px-3">
      <nav aria-label="Main" className="glass flex items-center gap-0.5 rounded-full p-1.5 sm:gap-2 sm:px-3">
        <a href="#fitur" className={item}>Features</a>
        <Dot />
        <a href="#cara" className={`${item} hidden min-[420px]:block`}>How it works</a>
        <Link href="/" aria-label="SplitBill, back to top" className="mx-1 grid size-10 shrink-0 place-items-center rounded-xl border border-white/10 bg-[#070a12] text-primary sm:mx-3">
          <ReceiptIcon className="size-5" />
        </Link>
        <Link href="/login" className={item}>Log in</Link>
        <Dot />
        <Link href="/register" className={item}>Sign up</Link>
      </nav>
    </header>
  );
}
