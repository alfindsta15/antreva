import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../engine/queue_engine.dart';
import '../widgets/common.dart';

class AppointmentScreen extends StatefulWidget {
  final QueueEngine engine;
  const AppointmentScreen({super.key, required this.engine});

  @override
  State<AppointmentScreen> createState() => _AppointmentScreenState();
}

class _AppointmentScreenState extends State<AppointmentScreen> {
  int _bid = branches.first.id;
  int _sid = polis.first.id;
  int _dayOffset = 1;

  String _two(int v) => v.toString().padLeft(2, '0');
  String _fmt(int ms) {
    final d = DateTime.fromMillisecondsSinceEpoch(ms);
    return '${d.year}-${_two(d.month)}-${_two(d.day)} ${_two(d.hour)}:${_two(d.minute)}';
  }

  @override
  Widget build(BuildContext context) {
    final e = widget.engine;
    final date = e.dayFromNow(_dayOffset);
    final times = e.slotTimes(_bid, date, _sid);
    final mine = e.appts.where((a) => a.cid == e.meId).toList().reversed.toList();

    return ListView(padding: const EdgeInsets.all(16), children: [
      AppCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('Booking janji temu', style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(height: 12),
          DropdownButtonFormField<int>(
            initialValue: _sid,
            decoration: const InputDecoration(labelText: 'Poli / layanan', border: OutlineInputBorder()),
            items: [for (final p in polis) DropdownMenuItem(value: p.id, child: Text(p.name))],
            onChanged: (v) => setState(() => _sid = v ?? _sid),
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<int>(
            initialValue: _bid,
            decoration: const InputDecoration(labelText: 'Cabang', border: OutlineInputBorder()),
            items: [for (final b in branches) DropdownMenuItem(value: b.id, child: Text(b.name))],
            onChanged: (v) => setState(() => _bid = v ?? _bid),
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<int>(
            initialValue: _dayOffset,
            decoration: const InputDecoration(labelText: 'Tanggal', border: OutlineInputBorder()),
            items: [for (var i = 1; i <= 7; i++) DropdownMenuItem(value: i, child: Text(e.dayFromNow(i)))],
            onChanged: (v) => setState(() => _dayOffset = v ?? _dayOffset),
          ),
          const SizedBox(height: 12),
          Text('Pilih jam (kapasitas ${QueueEngine.capacity} per slot)', style: Theme.of(context).textTheme.bodySmall),
          const SizedBox(height: 8),
          if (times.isEmpty) const Text('Cabang tutup pada hari ini.'),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final tm in times)
              Builder(builder: (_) {
                final i = e.slotInfo(_bid, _sid, date, tm);
                final off = i.closed || i.left < 1 || i.mine;
                return OutlinedButton(
                  onPressed: off ? null : () => runAction(context, () => e.book(_bid, _sid, date, tm), success: 'Booking berhasil'),
                  child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(tm),
                    Text(i.closed ? 'tutup' : i.mine ? 'bentrok' : '${i.left} sisa', style: const TextStyle(fontSize: 10)),
                  ]),
                );
              }),
          ]),
        ]),
      ),
      const SectionTitle('Booking saya'),
      if (mine.isEmpty) const EmptyBox('Belum ada booking.'),
      for (final a in mine)
        AppCard(
          child: Row(children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(poliById(a.sid).name, style: const TextStyle(fontWeight: FontWeight.w800)),
                Text('${branchById(a.bid).name} · ${_fmt(a.start)}'),
                Text(a.status == 'booked' ? 'Terjadwal' : 'Dibatalkan'),
              ]),
            ),
            if (a.status == 'booked')
              OutlinedButton(
                onPressed: () => runAction(context, () => e.cancelAppt(a), success: 'Booking dibatalkan'),
                child: const Text('Batalkan'),
              ),
          ]),
        ),
    ]);
  }
}
