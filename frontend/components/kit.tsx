'use client';

import Link from 'next/link';
import { createContext, ReactNode, useCallback, useContext, useEffect, useState } from 'react';
import { api, ApiError, query } from '@/lib/api';
import { money } from '@/lib/format';
import { toast as sonner } from 'sonner';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge as UiBadge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Skeleton } from '@/components/ui/skeleton';
import { Toaster } from '@/components/ui/sonner';
import { Table as UiTable, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';

/* ---------- Toast dan konfirmasi hapus ---------- */
type Feedback = { toast: (message: string, bad?: boolean) => void; confirm: (message: string) => Promise<boolean> };
const FeedbackContext = createContext<Feedback>(null!);
export const useFeedback = () => useContext(FeedbackContext);

export function FeedbackProvider({ children }: { children: ReactNode }) {
  const [ask, setAsk] = useState<{ message: string; resolve: (ok: boolean) => void } | null>(null);
  const toast = useCallback((message: string, bad = false) => { if (bad) sonner.error(message); else sonner.success(message); }, []);
  const confirm = useCallback((message: string) => new Promise<boolean>((resolve) => setAsk({ message, resolve })), []);
  const answer = (ok: boolean) => { ask?.resolve(ok); setAsk(null); };

  return (
    <FeedbackContext.Provider value={{ toast, confirm }}>
      {children}
      <AlertDialog open={!!ask} onOpenChange={(open) => !open && answer(false)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Confirm deletion</AlertDialogTitle>
            <AlertDialogDescription>{ask?.message}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <AlertDialogAction variant="destructive" onClick={() => answer(true)}>Delete</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
      <Toaster theme="dark" position="bottom-right" />
    </FeedbackContext.Provider>
  );
}

export function Modal({ open, title, onClose, children }: { open: boolean; title: string; onClose: () => void; children: ReactNode }) {
  return (
    <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
      <DialogContent aria-describedby={undefined} className="max-h-[90vh] overflow-y-auto">
        <DialogHeader><DialogTitle>{title}</DialogTitle></DialogHeader>
        {children}
      </DialogContent>
    </Dialog>
  );
}

/* ---------- Form ---------- */
const ErrorsContext = createContext<Record<string, string[]>>({});

type FormProps = {
  onSubmit: (data: Record<string, any>, form: HTMLFormElement) => Promise<unknown>;
  children: ReactNode;
  className?: string;
};

/** Cegah submit ganda; error 422 muncul di bawah field, error lain jadi toast. */
export function Form({ onSubmit, children, className }: FormProps) {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [busy, setBusy] = useState(false);
  const { toast } = useFeedback();
  return (
    <ErrorsContext.Provider value={errors}>
      <form
        className={className}
        onSubmit={async (e) => {
          e.preventDefault();
          const form = e.currentTarget;
          const data = Object.fromEntries(new FormData(form));
          setErrors({});
          setBusy(true);
          try {
            await onSubmit(data, form);
          } catch (err) {
            if (err instanceof ApiError && err.status === 422) setErrors(err.errors);
            else toast((err as Error).message, true);
          } finally {
            setBusy(false);
          }
        }}
      >
        <fieldset disabled={busy} className="bare">{children}</fieldset>
      </form>
    </ErrorsContext.Provider>
  );
}

export function FieldError({ name }: { name: string }) {
  const message = useContext(ErrorsContext)[name]?.[0];
  return message ? <span className="error" role="alert">{message}</span> : null;
}

/** Error 422 yang tidak punya field sendiri (mis. total peserta). */
export function OtherErrors({ prefix }: { prefix: string }) {
  const errors = useContext(ErrorsContext);
  return <>{Object.entries(errors).filter(([k]) => k.startsWith(prefix)).map(([k, v]) => <p key={k} className="error" role="alert">{v[0]}</p>)}</>;
}

export function Field({ label, name, children, ...props }: { label: string; name: string; children?: ReactNode } & Record<string, any>) {
  return (
    <div className="field">
      <Label htmlFor={`f-${name}`}>{label}</Label>
      {children ? <NativeSelect id={`f-${name}`} name={name} className="w-full" {...props}>{children}</NativeSelect>
        : props.type === 'textarea' ? <Textarea id={`f-${name}`} name={name} rows={2} {...{ ...props, type: undefined } as any} />
        : <Input id={`f-${name}`} name={name} {...props} />}
      <FieldError name={name} />
    </div>
  );
}

/* ---------- Data ---------- */
export function useApi<T = any>(path: string | null) {
  const [state, setState] = useState<{ data?: T; error?: string }>({});
  const [version, setVersion] = useState(0);
  useEffect(() => {
    if (!path) return;
    let live = true;
    api<T>('GET', path).then(
      (data) => live && setState({ data }),
      (err) => live && setState({ error: err.message }),
    );
    return () => { live = false; };
  }, [path, version]);
  return { ...state, reload: useCallback(() => setVersion((v) => v + 1), []) };
}

/** Daftar berhalaman dengan filter. */
export function usePaged<T = any>(path: string | null) {
  const [filters, setFilters] = useState<Record<string, unknown>>({});
  const [page, setPage] = useState(1);
  const result = useApi<{ data: T[]; meta: any; total_amount?: number }>(path && `${path}?${query({ ...filters, page })}`);
  return { ...result, setPage, search: (f: Record<string, unknown>) => { setFilters(f); setPage(1); result.reload(); } };
}

export function State({ error, empty }: { error?: string; empty?: string }) {
  if (error) return <p className="state error" role="alert">{error}</p>;
  if (empty) return <p className="state muted">{empty}</p>;
  return <div className="state grid gap-3" aria-busy="true"><Skeleton className="h-4 w-full" /><Skeleton className="mx-auto h-4 w-3/5" /></div>;
}

type Column<T> = { head: string; cell: (row: T) => ReactNode; num?: boolean };

export function Table<T>({ rows, error, columns, empty = 'No data yet.' }: { rows?: T[]; error?: string; columns: Column<T>[]; empty?: string }) {
  if (error) return <State error={error} />;
  if (!rows) return <State />;
  if (!rows.length) return <State empty={empty} />;
  return (
    <UiTable>
      <TableHeader>
        <TableRow>{columns.map((c) => <TableHead key={c.head} className={`text-muted-foreground ${c.num ? 'text-right' : ''}`}>{c.head}</TableHead>)}</TableRow>
      </TableHeader>
      <TableBody>
        {rows.map((row: any, i) => (
          <TableRow key={row.id ?? row.member_id ?? i}>{columns.map((c) => <TableCell key={c.head} className={`py-3 ${c.num ? 'text-right tabular-nums' : ''}`}>{c.cell(row)}</TableCell>)}</TableRow>
        ))}
      </TableBody>
    </UiTable>
  );
}

export function Pager({ meta, go }: { meta?: any; go: (page: number) => void }) {
  if (!meta || meta.last_page <= 1) return null;
  return (
    <nav className="row justify-center" aria-label="Pages">
      <Button variant="outline" size="sm" disabled={meta.current_page === 1} onClick={() => go(meta.current_page - 1)}>Previous</Button>
      <span className="muted">{meta.current_page} / {meta.last_page}</span>
      <Button variant="outline" size="sm" disabled={meta.current_page === meta.last_page} onClick={() => go(meta.current_page + 1)}>Next</Button>
    </nav>
  );
}

/* ---------- Tampilan kecil ---------- */
export const Net = ({ value }: { value: number }) => <span className={value > 0 ? 'plus' : value < 0 ? 'minus' : 'muted'}>{money(value)}</span>;
export const Badge = ({ children }: { children: ReactNode }) => <UiBadge variant="outline" className="align-middle font-sans tracking-normal">{children}</UiBadge>;
export const Category = ({ value }: { value: { name: string; color: string } }) => (
  <UiBadge variant="outline"><i className="dot" style={{ background: value.color }} />{value.name}</UiBadge>
);
export const Back = ({ href, children }: { href: string; children: ReactNode }) => <Link href={href} className="back">← {children}</Link>;

export function PageHead({ title, sub, children }: { title: ReactNode; sub?: ReactNode; children?: ReactNode }) {
  return (
    <header className="page-head">
      <div>
        <h1>{title}</h1>
        {sub && <p className="muted">{sub}</p>}
      </div>
      {children && <div className="actions">{children}</div>}
    </header>
  );
}

export function Stats({ items }: { items: [string, ReactNode, string?][] }) {
  return (
    <dl className="stats">
      {items.map(([label, value, tone]) => (
        <div key={label}><dt>{label}</dt><dd className={tone}>{value ?? '–'}</dd></div>
      ))}
    </dl>
  );
}
