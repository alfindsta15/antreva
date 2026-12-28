import { useState } from 'react';
import { ApiError, api } from '../api';
import { Badge, Button, Card, Field, Loading, Stat, Table, Td, useAsync, useToast } from '../components/ui';
import type { BusinessRow } from '../types';

interface Platform { businesses: number; active_businesses: number; tickets_today: number; users: number }

export default function Businesses({ onChanged }: { onChanged: (list: BusinessRow[]) => void }) {
  const toast = useToast();
  const list = useAsync(async () => {
    const rows = await api<BusinessRow[]>('/superadmin/businesses');
    onChanged(rows);
    return rows;
  }, []);
  const stats = useAsync(() => api<Platform>('/superadmin/overview'), []);
  const [form, setForm] = useState({ name: '', category: 'clinic', plan: 'basic', admin_name: '', admin_email: '', admin_password: '' });

  async function run(action: () => Promise<unknown>, ok: string) {
    try {
      await action();
      toast(ok);
      list.reload();
      stats.reload();
      return true;
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Terjadi kesalahan.', 'bad');
      return false;
    }
  }

  return (
    <>
      <h1 className="text-xl font-extrabold">Klinik penyewa (SaaS)</h1>
      {stats.data && (
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          <Stat label="Total klinik" value={stats.data.businesses} />
          <Stat label="Klinik aktif" value={stats.data.active_businesses} />
          <Stat label="Tiket hari ini" value={stats.data.tickets_today} />
          <Stat label="Total pengguna" value={stats.data.users} />
        </div>
      )}
      <Loading loading={list.loading && !list.data} error={list.error} />
      <Card title="Daftar klinik">
        <Table head={['Klinik', 'Cabang', 'Paket', 'Berlaku sampai', 'Status', 'Aksi']}>
          {list.data?.map((b) => (
            <tr key={b.id}>
              <Td><b>{b.name}</b><div className="text-xs text-slate-500">{b.slug}</div></Td>
              <Td>{b.branches}</Td>
              <Td>{b.plan ?? '-'}</Td>
              <Td>{b.subscription_ends_at ? new Date(b.subscription_ends_at).toLocaleDateString('id-ID') : '-'}</Td>
              <Td><Badge tone={b.status === 'active' ? 'ok' : 'bad'}>{b.status === 'active' ? 'Aktif' : 'Ditangguhkan'}</Badge></Td>
              <Td>
                <Button variant="ghost" onClick={() => run(() => api(`/superadmin/businesses/${b.id}`, { method: 'PUT', body: { status: b.status === 'active' ? 'suspended' : 'active' } }), 'Status klinik diperbarui')}>{b.status === 'active' ? 'Tangguhkan' : 'Aktifkan'}</Button>{' '}
                <Button variant="ghost" onClick={() => run(() => api(`/superadmin/businesses/${b.id}`, { method: 'PUT', body: { extend_months: 1 } }), 'Langganan diperpanjang 1 bulan')}>+1 bulan</Button>
              </Td>
            </tr>
          ))}
        </Table>
      </Card>

      <Card title="Tambah klinik">
        <form
          className="grid gap-3 sm:grid-cols-2"
          onSubmit={async (e) => {
            e.preventDefault();
            if (await run(() => api('/superadmin/businesses', { method: 'POST', body: form }), 'Klinik dibuat')) {
              setForm({ ...form, name: '', admin_name: '', admin_email: '', admin_password: '' });
            }
          }}
        >
          <Field label="Nama klinik" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
          <label className="block text-sm">
            <span className="mb-1 block text-slate-500">Paket</span>
            <select aria-label="Paket" className="min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3" value={form.plan} onChange={(e) => setForm({ ...form, plan: e.target.value })}>
              <option value="free">Free</option>
              <option value="basic">Basic</option>
              <option value="pro">Pro</option>
            </select>
          </label>
          <Field label="Nama admin" value={form.admin_name} onChange={(e) => setForm({ ...form, admin_name: e.target.value })} required />
          <Field label="Email admin" type="email" value={form.admin_email} onChange={(e) => setForm({ ...form, admin_email: e.target.value })} required />
          <Field label="Kata sandi admin (min. 8)" type="password" value={form.admin_password} onChange={(e) => setForm({ ...form, admin_password: e.target.value })} required minLength={8} />
          <div className="sm:col-span-2"><Button type="submit">Buat klinik</Button></div>
        </form>
      </Card>
    </>
  );
}
