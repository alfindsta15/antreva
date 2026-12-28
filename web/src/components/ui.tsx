import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode } from 'react';

export const cx = (...parts: (string | false | undefined | null)[]): string => parts.filter(Boolean).join(' ');

export function Card({ title, actions, children, className }: { title?: string; actions?: ReactNode; children: ReactNode; className?: string }) {
  return (
    <section className={cx('rounded-2xl border border-slate-200 bg-white p-4 shadow-sm', className)}>
      {(title || actions) && (
        <div className="mb-3 flex items-center justify-between gap-2">
          {title && <h2 className="text-base font-bold">{title}</h2>}
          {actions}
        </div>
      )}
      {children}
    </section>
  );
}

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'ghost' | 'danger' };

export function Button({ variant = 'primary', className, ...props }: ButtonProps) {
  const styles = {
    primary: 'bg-brand text-white hover:bg-blue-600',
    ghost: 'border border-brand text-brand hover:bg-blue-50',
    danger: 'bg-red-600 text-white hover:bg-red-700',
  }[variant];
  return (
    <button
      {...props}
      className={cx('min-h-10 rounded-xl px-4 text-sm font-semibold transition disabled:opacity-50', styles, className)}
    />
  );
}

export function Field({ label, ...props }: InputHTMLAttributes<HTMLInputElement> & { label: string }) {
  return (
    <label className="block text-sm">
      <span className="mb-1 block text-slate-500">{label}</span>
      <input {...props} className={cx('min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3', props.className)} />
    </label>
  );
}

export function Badge({ tone, children }: { tone: 'ok' | 'warn' | 'bad' | 'info'; children: ReactNode }) {
  const t = { ok: 'bg-green-100 text-green-700', warn: 'bg-amber-100 text-amber-700', bad: 'bg-red-100 text-red-700', info: 'bg-blue-100 text-blue-700' }[tone];
  return <span className={cx('inline-block rounded-full px-3 py-0.5 text-xs font-bold', t)}>{children}</span>;
}

export function Table({ head, children }: { head: string[]; children: ReactNode }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full text-left text-sm">
        <thead>
          <tr className="border-b border-slate-200 text-slate-500">
            {head.map((h) => (
              <th key={h} className="px-2 py-2 font-semibold">
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}

export const Td = ({ children, className }: { children: ReactNode; className?: string }) => (
  <td className={cx('border-b border-slate-100 px-2 py-2 align-middle', className)}>{children}</td>
);

export const Empty = ({ children }: { children: ReactNode }) => <p className="py-6 text-center text-sm text-slate-500">{children}</p>;

export function Stat({ label, value }: { label: string; value: ReactNode }) {
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4">
      <div className="text-2xl font-extrabold tabular-nums">{value}</div>
      <div className="text-sm text-slate-500">{label}</div>
    </div>
  );
}

// ---------------------------------------------------------------- toast
type ToastKind = 'ok' | 'bad';
const ToastCtx = createContext<(message: string, kind?: ToastKind) => void>(() => {});
export const useToast = () => useContext(ToastCtx);

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toast, setToast] = useState<{ message: string; kind: ToastKind } | null>(null);
  const notify = useCallback((message: string, kind: ToastKind = 'ok') => setToast({ message, kind }), []);
  useEffect(() => {
    if (!toast) return;
    const id = window.setTimeout(() => setToast(null), 3000);
    return () => window.clearTimeout(id);
  }, [toast]);
  return (
    <ToastCtx.Provider value={notify}>
      {children}
      {toast && (
        <div
          role="status"
          className={cx('fixed bottom-6 left-1/2 z-50 max-w-[90%] -translate-x-1/2 rounded-xl px-5 py-3 text-sm font-semibold text-white shadow-lg', toast.kind === 'bad' ? 'bg-red-600' : 'bg-navy')}
        >
          {toast.message}
        </div>
      )}
    </ToastCtx.Provider>
  );
}

// ---------------------------------------------------------------- data loading
export function useAsync<T>(fn: () => Promise<T>, deps: unknown[]) {
  const [state, setState] = useState<{ data?: T; error?: string; loading: boolean }>({ loading: true });
  const [tick, setTick] = useState(0);
  useEffect(() => {
    let alive = true;
    setState((s) => ({ ...s, loading: true, error: undefined }));
    fn()
      .then((data) => alive && setState({ data, loading: false }))
      .catch((e: Error) => alive && setState({ error: e.message, loading: false }));
    return () => {
      alive = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [...deps, tick]);
  return { ...state, reload: () => setTick((t) => t + 1) };
}

export function Loading({ error, loading }: { error?: string; loading: boolean }) {
  if (error) return <p className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>;
  if (loading) return <p className="py-4 text-sm text-slate-500">Memuat...</p>;
  return null;
}
