import { useState } from 'react';
import { ApiError, api } from '../api';
import { Badge, Button, Card, Empty, Field, Loading, Table, Td, useAsync, useToast } from '../components/ui';
import type { Service } from '../types';

interface Draft {
  name: string;
  prefix: string;
  duration_minutes: string;
  description: string;
}
const blank: Draft = { name: '', prefix: '', duration_minutes: '15', description: '' };

export default function Services() {
  const toast = useToast();
  const list = useAsync(() => api<Service[]>('/admin/services'), []);
  const [editing, setEditing] = useState<number | null>(null);
  const [draft, setDraft] = useState<Draft>(blank);
  const [fresh, setFresh] = useState<Draft>(blank);

  const body = (d: Draft) => ({ name: d.name, prefix: d.prefix, duration_minutes: Number(d.duration_minutes), description: d.description || null });

  async function run(action: () => Promise<unknown>, ok: string) {
    try {
      await action();
      toast(ok);
      list.reload();
      return true;
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Terjadi kesalahan.', 'bad');
      return false;
    }
  }

  return (
    <>
      <h1 className="text-xl font-extrabold">Poli</h1>
      <Loading loading={list.loading && !list.data} error={list.error} />
      <Card title="Daftar poli">
        {list.data && list.data.length > 0 ? (
          <Table head={['Nama', 'Awalan', 'Durasi', 'Status', 'Aksi']}>
            {list.data.map((s) =>
              editing === s.id ? (
                <tr key={s.id}>
                  <Td><Field label="Nama" aria-label="Nama poli" value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} /></Td>
                  <Td><Field label="Awalan" aria-label="Awalan" maxLength={1} value={draft.prefix} onChange={(e) => setDraft({ ...draft, prefix: e.target.value })} /></Td>
                  <Td><Field label="Menit" aria-label="Durasi" type="number" value={draft.duration_minutes} onChange={(e) => setDraft({ ...draft, duration_minutes: e.target.value })} /></Td>
                  <Td />
                  <Td>
                    <Button onClick={async () => (await run(() => api(`/admin/services/${s.id}`, { method: 'PUT', body: body(draft) }), 'Poli diperbarui')) && setEditing(null)}>Simpan</Button>{' '}
                    <Button variant="ghost" onClick={() => setEditing(null)}>Batal</Button>
                  </Td>
                </tr>
              ) : (
                <tr key={s.id}>
                  <Td>{s.name}</Td>
                  <Td><b>{s.prefix}</b></Td>
                  <Td>{s.duration_minutes} mnt</Td>
                  <Td><Badge tone={s.is_active ? 'ok' : 'bad'}>{s.is_active ? 'Aktif' : 'Nonaktif'}</Badge></Td>
                  <Td>
                    <Button variant="ghost" onClick={() => { setEditing(s.id); setDraft({ name: s.name, prefix: s.prefix, duration_minutes: String(s.duration_minutes), description: s.description ?? '' }); }}>Ubah</Button>{' '}
                    <Button variant="ghost" onClick={() => run(() => api(`/admin/services/${s.id}/toggle`, { method: 'POST' }), 'Status poli diperbarui')}>{s.is_active ? 'Nonaktifkan' : 'Aktifkan'}</Button>
                  </Td>
                </tr>
              ),
            )}
          </Table>
        ) : (
          <Empty>Belum ada poli.</Empty>
        )}
        <p className="mt-2 text-xs text-slate-500">Poli tidak dihapus agar riwayat antrian tetap utuh; cukup dinonaktifkan.</p>
      </Card>

      <Card title="Tambah poli">
        <form
          className="grid gap-3 sm:grid-cols-2"
          onSubmit={async (e) => {
            e.preventDefault();
            if (await run(() => api('/admin/services', { method: 'POST', body: body(fresh) }), 'Poli ditambahkan')) setFresh(blank);
          }}
        >
          <Field label="Nama poli" value={fresh.name} onChange={(e) => setFresh({ ...fresh, name: e.target.value })} required />
          <Field label="Awalan nomor (1 huruf)" maxLength={1} value={fresh.prefix} onChange={(e) => setFresh({ ...fresh, prefix: e.target.value })} required />
          <Field label="Durasi (menit)" type="number" min={5} max={120} value={fresh.duration_minutes} onChange={(e) => setFresh({ ...fresh, duration_minutes: e.target.value })} required />
          <Field label="Deskripsi" value={fresh.description} onChange={(e) => setFresh({ ...fresh, description: e.target.value })} />
          <div><Button type="submit">Tambah poli</Button></div>
        </form>
      </Card>
    </>
  );
}
