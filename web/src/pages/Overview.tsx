import { api } from '../api';
import { Card, Loading, Stat, Table, Td, useAsync } from '../components/ui';
import type { Branch, Overview as OverviewData } from '../types';

export default function Overview() {
  const o = useAsync(() => api<OverviewData>('/admin/overview'), []);
  const b = useAsync(() => api<Branch[]>('/admin/branches').catch(() => [] as Branch[]), []);
  const d = o.data;
  const max = Math.max(1, ...(d?.today_by_service.map((s) => s.total) ?? [1]));
  const name = (id: number) => b.data?.find((x) => x.id === id)?.name ?? `Cabang #${id}`;

  return (
    <>
      <h1 className="text-xl font-extrabold">Ringkasan</h1>
      <Loading loading={o.loading && !d} error={o.error} />
      {d && (
        <>
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
            <Stat label="Total pelanggan" value={d.total_customers} />
            <Stat label="Antrian aktif" value={d.active_queues} />
            <Stat label="Layanan selesai" value={d.completed_services} />
            <Stat label="Rata-rata tunggu" value={`${d.average_wait_minutes} mnt`} />
            <Stat label="Tidak hadir" value={d.no_show} />
          </div>
          <Card title="Antrian hari ini per poli">
            <div className="space-y-3">
              {d.today_by_service.map((s) => (
                <div key={s.service_id}>
                  <div className="flex justify-between text-sm">
                    <span>{s.name}</span>
                    <b>{s.total}</b>
                  </div>
                  <div className="h-2 overflow-hidden rounded-full bg-slate-200">
                    <div className="h-full bg-brand transition-all" style={{ width: `${Math.round((s.total / max) * 100)}%` }} />
                  </div>
                </div>
              ))}
            </div>
          </Card>
          <Card title="Layanan selesai per cabang">
            <Table head={['Cabang', 'Selesai']}>
              {d.branch_performance.map((r) => (
                <tr key={r.branch_id}>
                  <Td>{name(r.branch_id)}</Td>
                  <Td>{r.completed}</Td>
                </tr>
              ))}
            </Table>
          </Card>
        </>
      )}
    </>
  );
}
