import { useEffect, useState } from 'react';
import { AuthProvider, useAuth } from './auth';
import { ToastProvider, cx } from './components/ui';
import { setBusinessId, api } from './api';
import type { BusinessRow } from './types';
import Login from './pages/Login';
import Overview from './pages/Overview';
import Live from './pages/Live';
import Services from './pages/Services';
import Branches from './pages/Branches';
import Staff from './pages/Staff';
import Reports from './pages/Reports';
import Audit from './pages/Audit';
import Businesses from './pages/Businesses';

const NAV = [
  { id: 'ringkasan', label: 'Ringkasan', roles: ['branch_admin', 'business_admin', 'super_admin'] },
  { id: 'live', label: 'Antrian live', roles: ['business_admin', 'super_admin'] },
  { id: 'poli', label: 'Poli', roles: ['business_admin', 'super_admin'] },
  { id: 'cabang', label: 'Cabang dan jam', roles: ['business_admin', 'super_admin'] },
  { id: 'staf', label: 'Staf', roles: ['business_admin', 'super_admin'] },
  { id: 'laporan', label: 'Laporan', roles: ['branch_admin', 'business_admin', 'super_admin'] },
  { id: 'audit', label: 'Audit log', roles: ['branch_admin', 'business_admin', 'super_admin'] },
  { id: 'klinik', label: 'Klinik (SaaS)', roles: ['super_admin'] },
] as const;

export default function App() {
  return (
    <ToastProvider>
      <AuthProvider>
        <Shell />
      </AuthProvider>
    </ToastProvider>
  );
}

function Shell() {
  const { user, ready } = useAuth();
  if (!ready) return <p className="p-6 text-sm text-slate-500">Memuat...</p>;
  return user ? <Dashboard /> : <Login />;
}

function Dashboard() {
  const { user, logout } = useAuth();
  const role = user!.role ?? 'customer';
  const items = NAV.filter((n) => (n.roles as readonly string[]).includes(role));
  const [route, setRoute] = useState(() => window.location.hash.replace(/^#\//, '') || 'ringkasan');
  const [business, setBusiness] = useState<number | null>(null);
  const [businesses, setBusinesses] = useState<BusinessRow[]>([]);

  useEffect(() => {
    const onHash = () => setRoute(window.location.hash.replace(/^#\//, '') || 'ringkasan');
    window.addEventListener('hashchange', onHash);
    return () => window.removeEventListener('hashchange', onHash);
  }, []);

  // Super admin memilih klinik yang dikelola.
  useEffect(() => {
    if (role !== 'super_admin') return;
    api<BusinessRow[]>('/superadmin/businesses').then((list) => {
      setBusinesses(list);
      setBusiness((cur) => {
        const next = cur ?? list[0]?.id ?? null;
        setBusinessId(next);
        return next;
      });
    });
  }, [role]);

  const current = items.some((n) => n.id === route) ? route : 'ringkasan';
  const needsBusiness = role === 'super_admin' && current !== 'klinik';
  const key = `${current}-${business ?? 0}`;

  return (
    <div className="min-h-screen md:flex">
      <aside className="bg-navy p-4 text-white md:min-h-screen md:w-60 md:shrink-0">
        <div className="mb-4 text-lg font-extrabold tracking-wide">ANTREVA</div>
        <div className="mb-3 text-xs opacity-70">{user!.name}</div>
        <nav className="flex gap-1 overflow-x-auto md:flex-col">
          {items.map((n) => (
            <a
              key={n.id}
              href={`#/${n.id}`}
              className={cx('whitespace-nowrap rounded-xl px-3 py-2 text-sm font-semibold', current === n.id ? 'bg-brand' : 'hover:bg-white/10')}
            >
              {n.label}
            </a>
          ))}
        </nav>
        <button onClick={logout} className="mt-4 rounded-xl border border-white/30 px-3 py-2 text-sm hover:bg-white/10">
          Keluar
        </button>
      </aside>

      <main className="min-w-0 flex-1 space-y-4 p-4 md:p-6">
        {role === 'super_admin' && current !== 'klinik' && (
          <label className="flex items-center gap-2 text-sm">
            <span className="text-slate-500">Klinik yang dikelola</span>
            <select
              className="min-h-10 rounded-xl border border-slate-300 bg-white px-3"
              value={business ?? ''}
              onChange={(e) => {
                const id = Number(e.target.value);
                setBusinessId(id);
                setBusiness(id);
              }}
            >
              {businesses.map((b) => (
                <option key={b.id} value={b.id}>
                  {b.name}
                </option>
              ))}
            </select>
          </label>
        )}

        {needsBusiness && business === null ? (
          <p className="text-sm text-slate-500">Belum ada klinik. Buat klinik pertama di menu Klinik (SaaS).</p>
        ) : (
          <div key={key} className="space-y-4">
            {current === 'ringkasan' && <Overview />}
            {current === 'live' && <Live />}
            {current === 'poli' && <Services />}
            {current === 'cabang' && <Branches />}
            {current === 'staf' && <Staff />}
            {current === 'laporan' && <Reports />}
            {current === 'audit' && <Audit />}
            {current === 'klinik' && <Businesses onChanged={(list) => setBusinesses(list)} />}
          </div>
        )}
      </main>
    </div>
  );
}
