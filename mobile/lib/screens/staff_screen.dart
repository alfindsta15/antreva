import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../engine/queue_engine.dart';
import '../widgets/common.dart';

/// Antarmuka staf (demo lokal). Di produksi dibatasi peran staff + cabang oleh backend.
class StaffScreen extends StatefulWidget {
  final QueueEngine engine;
  const StaffScreen({super.key, required this.engine});

  @override
  State<StaffScreen> createState() => _StaffScreenState();
}

class _StaffScreenState extends State<StaffScreen> {
  int _bid = branches.first.id;
  int _sid = polis.first.id;
  final _reason = TextEditingController();

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.engine,
      builder: (context, _) {
        final e = widget.engine;
        final all = e.todays(_bid, _sid);
        final live = all.where((t) => t.st.active).toList()..sort((a, b) => a.n.compareTo(b.n));
        int count(QStatus s) => all.where((t) => t.st == s).length;
        final noShow = all.where((t) => (t.cancelReason ?? '').startsWith('Tidak hadir')).length;

        return Scaffold(
          appBar: AppBar(title: const Text('Loket staf (demo)')),
          body: ListView(padding: const EdgeInsets.all(16), children: [
            AppCard(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                const Text('Kode kehadiran hari ini (tampilkan di meja pendaftaran)'),
                Text(e.clinicCode(), style: Theme.of(context).textTheme.displayMedium?.copyWith(fontWeight: FontWeight.w800)),
              ]),
            ),
            AppCard(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                DropdownButtonFormField<int>(
                  initialValue: _bid,
                  decoration: const InputDecoration(labelText: 'Cabang', border: OutlineInputBorder()),
                  items: [for (final b in branches) DropdownMenuItem(value: b.id, child: Text(b.name))],
                  onChanged: (v) => setState(() => _bid = v ?? _bid),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: _sid,
                  decoration: const InputDecoration(labelText: 'Poli / layanan', border: OutlineInputBorder()),
                  items: [for (final p in polis) DropdownMenuItem(value: p.id, child: Text(p.name))],
                  onChanged: (v) => setState(() => _sid = v ?? _sid),
                ),
                const SizedBox(height: 12),
                Wrap(spacing: 8, runSpacing: 8, children: [
                  FilledButton(
                    onPressed: () => runAction(context, () => e.callNext(_bid, _sid), success: 'Antrian dipanggil'),
                    child: const Text('Panggil berikutnya (yang sudah tiba)'),
                  ),
                  OutlinedButton(
                    onPressed: () => runAction(context, () => e.addDummyPatient(_bid, _sid)),
                    child: const Text('Tambah pasien dummy (belum tiba)'),
                  ),
                ]),
              ]),
            ),
            AppCard(
              child: Wrap(spacing: 24, runSpacing: 8, children: [
                _Num('Menunggu', count(QStatus.waiting)),
                _Num('Aktif', count(QStatus.called) + count(QStatus.serving)),
                _Num('Selesai', count(QStatus.completed)),
                _Num('Tidak hadir', noShow),
              ]),
            ),
            AppCard(
              child: TextField(
                controller: _reason,
                decoration: const InputDecoration(
                    labelText: 'Alasan melewati (wajib untuk Lewati)', border: OutlineInputBorder()),
              ),
            ),
            if (live.isEmpty) const EmptyBox('Tidak ada antrian aktif di loket ini.'),
            for (final t in live)
              AppCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
                    Text(t.disp, style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontWeight: FontWeight.w800)),
                    StatusChip(t.st),
                  ]),
                  Text('${t.cid == e.meId ? 'Pasien (Anda)' : 'Pasien dummy'} · ${t.arrived ? 'sudah tiba' : 'belum tiba'} · dipanggil ulang ${t.recall}x'),
                  const SizedBox(height: 8),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    if (t.st == QStatus.waiting && !t.arrived)
                      OutlinedButton(
                          onPressed: () => runAction(context, () => e.checkIn(t, null, byStaff: true)), child: const Text('Tandai hadir')),
                    if (t.st == QStatus.called) ...[
                      FilledButton(onPressed: () => runAction(context, () => e.recall(t)), child: const Text('Panggil ulang')),
                      FilledButton(onPressed: () => runAction(context, () => e.start(t)), child: const Text('Mulai layanan')),
                      FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: Colors.red.shade700),
                        onPressed: () => runAction(context, () {
                          e.skip(t, _reason.text);
                          _reason.clear();
                        }),
                        child: const Text('Lewati'),
                      ),
                    ],
                    if (t.st == QStatus.serving)
                      FilledButton(onPressed: () => runAction(context, () => e.complete(t)), child: const Text('Selesaikan')),
                  ]),
                ]),
              ),
            const SizedBox(height: 16),
            OutlinedButton(
              onPressed: () async {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (ctx) => AlertDialog(
                    title: const Text('Reset data demo?'),
                    content: const Text('Semua tiket, booking, dan notifikasi demo akan dihapus.'),
                    actions: [
                      TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
                      TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Reset')),
                    ],
                  ),
                );
                if (ok == true) await e.reset();
              },
              child: const Text('Reset data demo'),
            ),
          ]),
        );
      },
    );
  }
}

class _Num extends StatelessWidget {
  final String label;
  final int value;
  const _Num(this.label, this.value);

  @override
  Widget build(BuildContext context) => Column(children: [
        Text('$value', style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
        Text(label, style: Theme.of(context).textTheme.bodySmall),
      ]);
}
