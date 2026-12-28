import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../engine/queue_engine.dart';
import '../widgets/common.dart';
import '../widgets/ticket_card.dart';

class QueueScreen extends StatefulWidget {
  final QueueEngine engine;
  const QueueScreen({super.key, required this.engine});

  @override
  State<QueueScreen> createState() => _QueueScreenState();
}

class _QueueScreenState extends State<QueueScreen> {
  int _bid = branches.first.id;
  int _sid = polis.first.id;

  @override
  Widget build(BuildContext context) {
    final e = widget.engine;
    final live = e.tickets.where((t) => t.cid == e.meId && t.st.active).toList().reversed.toList();
    return ListView(padding: const EdgeInsets.all(16), children: [
      AppCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(clinicName, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          const Text('Ambil nomor dari mana saja tanpa antre di lokasi. Namun Anda wajib datang ke klinik dan check-in sebelum dipanggil.'),
          const SizedBox(height: 14),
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
            items: [for (final p in polis) DropdownMenuItem(value: p.id, child: Text('${p.name} (${p.minutes} mnt)'))],
            onChanged: (v) => setState(() => _sid = v ?? _sid),
          ),
          const SizedBox(height: 14),
          FilledButton(
            onPressed: () => runAction(context, () {
              final t = e.issue(e.meId, _bid, _sid);
              ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Nomor antrian ${t.disp} berhasil dibuat')));
            }),
            child: const Text('Ambil nomor antrian'),
          ),
        ]),
      ),
      const SectionTitle('Antrian aktif'),
      if (live.isEmpty)
        const EmptyBox('Belum ada antrian aktif. Ambil nomor di atas, lalu datang ke klinik sesuai estimasi.')
      else
        for (final t in live) TicketCard(key: ValueKey(t.id), engine: e, ticket: t),
    ]);
  }
}
