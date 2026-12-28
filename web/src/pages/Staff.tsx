import { useState } from 'react';
import { ApiError, api } from '../api';
import { Badge, Button, Card, Empty, Field, Loading, Table, Td, useAsync, useToast } from '../components/ui';
import type { Branch, StaffMember } from '../types';

export default function Staff() {
  const toast = useToast();
  const staff = useAsync(() => api<StaffMember[]>('/admin/staff'), []);
  const branches = useAsync(() => api<Branch[]>('/admin/branches'), []);
  const [form, setForm] = useState({ name: '', email: '', password: '', branch_id: '' });
  const [confirm, setConfirm] = useState<number | null>(null);
  const branchName = (id: number | null) => branches.data?.find((b) => b.id === id)?.name ?? '-';

  async function run(action: () => Promise<unknown>, ok: string) {
    try {
      await action();
      toast(ok);
      staff.reload();
      return true;
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Terjadi kesalahan.', 'bad');
      return false;
    }
  }

  return (
    <>
      <h1 className="text-xl font-extrabold">Staf</h1>
      <Loading loading={staff.loading && !staff.data} error={staff.error} />
      <Card title="Daftar staf">
        {staff.data && staff.data.length > 0 ? (
          <Table head={['Nama', 'Email', 'Cabang', 'Status', 'Aksi']}>
            {staff.data.map((s) => (
              <tr key={s.id}>
                <Td>{s.name}</Td>
                <Td>{s.email}</Td>
                <Td>{branchName(s.branch_id)}</Td>
                <Td><Badge tone={s.active ? 'ok' : 'bad'}>{s.active ? 'Aktif' : 'Nonaktif'}</Badge></Td>
                <Td>
                  <Button variant="ghost" onClick={() => run(() => api(`/admin/staff/${s.id}/toggle`, { method: 'POST' }), 'Status staf diperbarui')}>{s.active ? 'Nonaktifkan' : 'Aktifkan'}</Button>{' '}
                  {confirm === s.id ? (
                    <Button variant="danger" onClick={async () => { await run(() => api(`/admin/staff/${s.id}`, { method: 'DELETE' }), 'Staf dihapus'); setConfirm(null); }}>Klik lagi untuk menghapus</Button>
                  ) : (
                    <Button variant="ghost" onClick={() => setConfirm(s.id)}>Hapus</Button>
                  )}
                </Td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty>Belum ada staf.</Empty>
        )}
        <p className="mt-2 text-xs text-slate-500">Menghapus staf menonaktifkan akun dan mencabut sesi login; riwayat tetap utuh.</p>
      </Card>

      <Card title="Tambah staf">
        <form
          className="grid gap-3 sm:grid-cols-2"
          onSubmit={async (e) => {
            e.preventDefault();
            const ok = await run(() => api('/admin/staff', { method: 'POST', body: { ...form, branch_id: Number(form.branch_id) } }), 'Staf ditambahkan');
            if (ok) setForm({ name: '', email: '', password: '', branch_id: '' });
          }}
        >
          <Field label="Nama" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
          <Field label="Email" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required />
          <Field label="Kata sandi awal (min. 8 karakter)" type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required minLength={8} />
          <label className="block text-sm">
            <span className="mb-1 block text-slate-500">Cabang</span>
            <select aria-label="Cabang staf" className="min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3" value={form.branch_id} onChange={(e) => setForm({ ...form, branch_id: e.target.value })} required>
              <option value="">Pilih cabang</option>
              {branches.data?.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          </label>
          <div><Button type="submit">Tambah staf</Button></div>
        </form>
      </Card>
    </>
  );
}
