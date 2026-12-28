import 'package:flutter/material.dart';

import '../engine/queue_engine.dart';
import '../widgets/common.dart';
import '../widgets/ticket_card.dart';

class NotificationScreen extends StatelessWidget {
  final QueueEngine engine;
  const NotificationScreen({super.key, required this.engine});

  String _time(int ms) {
    final d = DateTime.fromMillisecondsSinceEpoch(ms);
    return '${d.hour.toString().padLeft(2, '0')}:${d.minute.toString().padLeft(2, '0')}';
  }

  @override
  Widget build(BuildContext context) {
    final mine = engine.notifs.where((n) => n.uid == engine.meId).toList();
    if (mine.isEmpty) return ListView(padding: const EdgeInsets.all(16), children: const [EmptyBox('Belum ada notifikasi.')]);
    return ListView(padding: const EdgeInsets.all(16), children: [
      for (final n in mine)
        AppCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(n.title, style: const TextStyle(fontWeight: FontWeight.w800)),
            Text('${n.body} · ${_time(n.ts)}', style: Theme.of(context).textTheme.bodySmall),
          ]),
        ),
    ]);
  }
}

class HistoryScreen extends StatelessWidget {
  final QueueEngine engine;
  const HistoryScreen({super.key, required this.engine});

  @override
  Widget build(BuildContext context) {
    final past = engine.tickets.where((t) => t.cid == engine.meId && !t.st.active).toList().reversed.toList();
    return ListView(padding: const EdgeInsets.all(16), children: [
      if (past.isEmpty) const EmptyBox('Riwayat antrian masih kosong.'),
      for (final t in past) TicketCard(key: ValueKey(t.id), engine: engine, ticket: t),
    ]);
  }
}
