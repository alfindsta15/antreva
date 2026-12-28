import { useState } from 'react';
import { api } from '../api';
import { Button, Card, Loading, Table, Td, useAsync } from '../components/ui';
import type { Report, ReportRow } from '../types';

const RANGES = [['today', 'Hari ini'], ['7', '7 hari'], ['all', 'Semua']] as const;

function ReportTable({ rows }: { rows: ReportRow[] }) {
  return (
    <Table head={['Nama', 'Tiket', 'Selesai', 'Batal', 'Tidak hadir', 'Rata tunggu', 'Rata layanan']}>
      {rows.map((r) => (
        <tr key={r.label}>
          <Td>{r.label}</Td>
          <Td>{r.total}</Td>
          <Td>{r.done}</Td>
          <Td>{r.cancel}</Td>
          <Td>{r.no_show}</Td>
          <Td>{r.avg_wait_minutes} mnt</Td>
          <Td>{r.avg_service_minutes} mnt</Td>
        </tr>
      ))}
    </Table>
  );
}

export default function Reports() {
  const [range, setRange] = useState<'today' | '7' | 'all'>('today');
  const r = useAsync(() => api<Report>(`/admin/reports?range=${range}`), [range]);
  return (
    <>
      <h1 className="text-xl font-extrabold">Laporan</h1>
      <div className="flex gap-2">
        {RANGES.map(([id, label]) => (
          <Button key={id} variant={range === id ? 'primary' : 'ghost'} onClick={() => setRange(id)}>{label}</Button>
        ))}
      </div>
      <Loading loading={r.loading && !r.data} error={r.error} />
      {r.data && (
        <>
          <Card title="Per poli"><ReportTable rows={r.data.by_service} /></Card>
          <Card title="Per cabang"><ReportTable rows={r.data.by_branch} /></Card>
        </>
      )}
    </>
  );
}
