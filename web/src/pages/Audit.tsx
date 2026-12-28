import { api } from '../api';
import { Card, Empty, Loading, Table, Td, useAsync } from '../components/ui';
import type { AuditEntry } from '../types';

export default function Audit() {
  const a = useAsync(() => api<AuditEntry[]>('/admin/audit-logs'), []);
  return (
    <>
      <h1 className="text-xl font-extrabold">Audit log</h1>
      <Loading loading={a.loading && !a.data} error={a.error} />
      <Card>
        {a.data && a.data.length > 0 ? (
          <Table head={['Waktu', 'Aksi', 'Entitas', 'Pelaku']}>
            {a.data.map((l) => (
              <tr key={l.id}>
                <Td>{new Date(l.created_at).toLocaleString('id-ID')}</Td>
                <Td><b>{l.action}</b></Td>
                <Td>{l.entity_type ? `${l.entity_type} #${l.entity_id ?? ''}` : '-'}</Td>
                <Td>{l.actor_id ?? 'sistem'}</Td>
              </tr>
            ))}
          </Table>
        ) : (
          <Empty>Belum ada aktivitas tercatat.</Empty>
        )}
      </Card>
    </>
  );
}
