import { useState } from 'react';
import { ApiError, api } from '../api';
import { Button, Card, Field, Loading, Table, Td, useAsync, useToast } from '../components/ui';
import type { Branch } from '../types';

const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const ORDER = [1, 2, 3, 4, 5, 6, 0];

interface Day { closed: boolean; open: string; close: string }

const toDays = (b: Branch): Record<number, Day> =>
  Object.fromEntries(
    ORDER.map((wd) => {
      const r = b.operating_hours?.[String(wd)];
      return [wd, { closed: !r, open: String(r?.[0] ?? 8), close: String(r?.[1] ?? 17) }];
    }),
  );

export default function Branches() {
  const list = useAsync(() => api<Branch[]>('/admin/branches'), []);
  return (
    <>
      <h1 className="text-xl font-extrabold">Cabang dan jam operasional</h1>
      <Loading loading={list.loading && !list.data} error={list.error} />
      {list.data?.map((b) => <BranchCard key={`${b.id}-${JSON.stringify(b.operating_hours)}`} branch={b} onSaved={list.reload} />)}
      <p className="text-xs text-slate-500">Hari libur nasional tutup: belum dihitung otomatis.</p>
    </>
  );
}

function BranchCard({ branch, onSaved }: { branch: Branch; onSaved: () => void }) {
  const toast = useToast();
  const [days, setDays] = useState(() => toDays(branch));
  const [info, setInfo] = useState({ name: branch.name, address: branch.address ?? '', phone: branch.phone ?? '' });

  async function saveHours() {
    const hours: Record<number, [number, number] | null> = {};
    for (const wd of ORDER) {
      const d = days[wd];
      hours[wd] = d.closed ? null : [Number(d.open), Number(d.close)];
    }
    try {
      await api(`/admin/branches/${branch.id}/hours`, { method: 'PUT', body: { hours } });
      toast('Jam operasional disimpan');
      onSaved();
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Terjadi kesalahan.', 'bad');
    }
  }

  async function saveInfo() {
    try {
      await api(`/admin/branches/${branch.id}`, { method: 'PUT', body: info });
      toast('Data cabang disimpan');
      onSaved();
    } catch (e) {
      toast(e instanceof ApiError ? e.message : 'Terjadi kesalahan.', 'bad');
    }
  }

  return (
    <Card title={branch.name}>
      <div className="grid gap-3 sm:grid-cols-3">
        <Field label="Nama cabang" value={info.name} onChange={(e) => setInfo({ ...info, name: e.target.value })} />
        <Field label="Alamat" value={info.address} onChange={(e) => setInfo({ ...info, address: e.target.value })} />
        <Field label="Telepon" value={info.phone} onChange={(e) => setInfo({ ...info, phone: e.target.value })} />
      </div>
      <div className="mt-2"><Button variant="ghost" onClick={saveInfo}>Simpan data cabang</Button></div>

      <div className="mt-4">
        <Table head={['Hari', 'Buka (jam)', 'Tutup (jam)', 'Libur']}>
          {ORDER.map((wd) => (
            <tr key={wd}>
              <Td>{DAYS[wd]}</Td>
              <Td><input aria-label={`Buka ${DAYS[wd]} ${branch.id}`} className="min-h-10 w-24 rounded-xl border border-slate-300 px-3" type="number" min={0} max={23} value={days[wd].open} disabled={days[wd].closed} onChange={(e) => setDays({ ...days, [wd]: { ...days[wd], open: e.target.value } })} /></Td>
              <Td><input aria-label={`Tutup ${DAYS[wd]} ${branch.id}`} className="min-h-10 w-24 rounded-xl border border-slate-300 px-3" type="number" min={1} max={24} value={days[wd].close} disabled={days[wd].closed} onChange={(e) => setDays({ ...days, [wd]: { ...days[wd], close: e.target.value } })} /></Td>
              <Td><input aria-label={`Libur ${DAYS[wd]} ${branch.id}`} type="checkbox" checked={days[wd].closed} onChange={(e) => setDays({ ...days, [wd]: { ...days[wd], closed: e.target.checked } })} /></Td>
            </tr>
          ))}
        </Table>
      </div>
      <div className="mt-3"><Button onClick={saveHours}>Simpan jam operasional</Button></div>
    </Card>
  );
}
