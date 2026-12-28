import 'dart:ui' show FontFeature;
import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../engine/queue_engine.dart';
import 'common.dart';

class TicketCard extends StatefulWidget {
  final QueueEngine engine;
  final Ticket ticket;
  const TicketCard({super.key, required this.engine, required this.ticket});

  @override
  State<TicketCard> createState() => _TicketCardState();
}

class _TicketCardState extends State<TicketCard> {
  final _code = TextEditingController();

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final e = widget.engine;
    final t = widget.ticket;
    final k = e.track(t);
    final waiting = t.st == QStatus.waiting;
    final theme = Theme.of(context);

    return AppCard(
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('${poliById(t.sid).name} · ${branchById(t.bid).name}', style: theme.textTheme.bodySmall),
              Text(t.disp,
                  style: theme.textTheme.displayMedium?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: theme.colorScheme.primary,
                      fontFeatures: const [FontFeature.tabularFigures()])),
            ]),
          ),
          StatusChip(t.st),
        ]),
        if (t.st.active) ...[
          const SizedBox(height: 12),
          Row(mainAxisAlignment: MainAxisAlignment.spaceAround, children: [
            _Stat('Sedang dilayani', k.current ?? '—'),
            _Stat('Di depan Anda', '${k.ahead}'),
            _Stat('Estimasi', '${k.etaMinutes} mnt'),
          ]),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(99),
            child: LinearProgressIndicator(value: k.percent / 100, minHeight: 8),
          ),
        ],
        if (waiting && t.arrived)
          const Padding(
            padding: EdgeInsets.only(top: 12),
            child: Text('✓ Anda sudah tiba di klinik. Tunggu panggilan.',
                style: TextStyle(color: Color(0xFF16A34A), fontWeight: FontWeight.w700)),
          ),
        if (waiting && !t.arrived) ...[
          const SizedBox(height: 12),
          _Callout(
              'Anda wajib datang ke klinik dan check-in sebelum dipanggil.'
              '${t.passedAt != null ? ' Giliran Anda terlewati: check-in dalam ${QueueEngine.graceMin} menit atau nomor dibatalkan.' : ''}'),
          const SizedBox(height: 10),
          TextField(
            controller: _code,
            keyboardType: TextInputType.number,
            maxLength: 4,
            decoration: const InputDecoration(
                labelText: 'Kode kehadiran (ada di meja pendaftaran)', counterText: '', border: OutlineInputBorder()),
          ),
          const SizedBox(height: 8),
          FilledButton(
            onPressed: () => runAction(context, () {
              e.checkIn(t, _code.text);
              _code.clear();
            }, success: 'Check-in berhasil'),
            child: const Text('Saya sudah tiba (check-in)'),
          ),
        ],
        if (t.st == QStatus.called) ...[const SizedBox(height: 12), const _Callout('Giliran Anda. Silakan menuju loket.')],
        if (t.skipReason != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text('Alasan dilewati: ${t.skipReason}')),
        if (t.cancelReason != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text('Alasan batal: ${t.cancelReason}')),
        if (waiting || t.st == QStatus.called)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: OutlinedButton(
              onPressed: () => runAction(context, () => e.cancel(t), success: 'Antrian dibatalkan'),
              child: const Text('Batalkan antrian'),
            ),
          ),
      ]),
    );
  }
}

class _Stat extends StatelessWidget {
  final String label, value;
  const _Stat(this.label, this.value);

  @override
  Widget build(BuildContext context) => Column(children: [
        Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
        Text(label, style: Theme.of(context).textTheme.bodySmall),
      ]);
}

class _Callout extends StatelessWidget {
  final String text;
  const _Callout(this.text);

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: const Color(0xFFFFF3D6), borderRadius: BorderRadius.circular(12)),
        child: Text(text, style: const TextStyle(color: Color(0xFF7A4B00), fontWeight: FontWeight.w700)),
      );
}
