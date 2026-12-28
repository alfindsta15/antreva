import { useEffect, useState } from 'react';
import { api } from '../api';
import { Badge, Button, Card, Empty, Loading, Table, Td, useAsync, useToast } from '../components/ui';
import type { Branch, Service, Ticket } from '../types';

const STATUS: Record<Ticket['status'], string> = {
  waiting: 'Menunggu', called: 'Dipanggil', serving: 'Dilayani', completed: 'Selesai', skipped: 'Dilewati', cancelled: 'Dibatalkan',
};

export default function Live() {
  const toast = useToast();
  const branches = useAsync(() => api<Branch[]>('/admin/branches'), []);
  const services = useAsync(() => api<Service[]>('/admin/services'), []);
  const [bid, setBid] = useState<number | null>(null);
  const [sid, setSid] = useState<number | null>(null);

  useEffect(() => {
    if (bid === null && branches.data?.length) setBid(branches.data[0].id);
    if (sid === null && services.data?.length) setSid(services.data.find((s) => s.is_active)?.id ?? services.data[0].id);
  }, [branches.data, services.data, bid, sid]);

  const tickets = useAsync(
    () => (bid && sid ? api<Ticket[]>(`/staff/queues?branch_id=${bid}&service_id=${sid}`) : Promise.resolve([] as Ticket[])),
    [bid, sid],
  );
  const code = useAsync(() => (bid ? api<{ code: string; date: string }>(`/staff/checkin-code?branch_id=${bid}`) : Promise.resolve(null)), [bid]);

  useEffect(() => {
    const id = window.setInterval(() => tickets.reload(), 5000);
    return () => window.clearInterval(id);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [bid, sid]);

  async function markPresent(id: number) {
    try {
      await api(`/staff/queues/${id}/check-in`, { method: 'POST' });
      toast('Pasien ditandai hadir');
      tickets.reload();
    } catch (e) {
      toast((e as Error).message, 'bad');
    }
  }

  return (
    <>
      <h1 className="text-xl font-extrabold">Antrian live</h1>
      <Loading loading={branches.loading || services.loading} error={branches.error || services.error} />
      <Card>
        <div className="grid gap-3 sm:grid-cols-3">
          <label className="text-sm">
            <span className="mb-1 block text-slate-500">Cabang</span>
            <select aria-label="Cabang" className="min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3" value={bid ?? ''} onChange={(e) => setBid(Number(e.target.value))}>
              {branches.data?.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          </label>
          <label className="text-sm">
            <span className="mb-1 block text-slate-500">Poli</span>
            <select aria-label="Poli" className="min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3" value={sid ?? ''} onChange={(e) => setSid(Number(e.target.value))}>
              {services.data?.map((s) => <option key={s.id} value={s.id}>{s.name}{s.is_active ? '' : ' (nonaktif)'}</option>)}
            </select>
          </label>
          <div className="text-sm">
            <span className="mb-1 block text-slate-500">Kode kehadiran hari ini</span>
            <div className="text-3xl font-extrabold tabular-nums text-brand" data-testid="checkin-code">{code.data?.code ?? '—'}</div>
          </div>
        </div>
      </Card>
      <Card title="Antrian berjalan hari ini">
        {tickets.data && tickets.data.length > 0 ? (
          <Table head={['Nomor', 'Status', 'Kehadiran', 'Diambil', 'Aksi']}>
            {tickets.data.map((t) => (
              <tr key={t.id}>
                <Td><b>{t.display_number}</b></Td>
                <Td><Badge tone={t.status === 'called' ? 'warn' : t.status === 'serving' ? 'ok' : 'info'}>{STATUS[t.status]}</Badge></Td>
                <Td>{t.arrived ? 'Hadir' : 'Belum tiba'}</Td>
                <Td>{new Date(t.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}</Td>
                <Td>{t.status === 'waiting' && !t.arrived && <Button variant="ghost" onClick={() => markPresent(t.id)}>Tandai hadir</Button>}</Td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty>Tidak ada antrian aktif.</Empty>
        )}
      </Card>
    </>
  );
}
