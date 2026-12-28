import 'package:flutter/material.dart';

import '../engine/queue_engine.dart';

/// Menjalankan aksi mesin antrian; pesan galat domain ditampilkan sebagai SnackBar.
void runAction(BuildContext context, VoidCallback action, {String? success}) {
  final messenger = ScaffoldMessenger.of(context);
  messenger.hideCurrentSnackBar();
  try {
    action();
    if (success != null) messenger.showSnackBar(SnackBar(content: Text(success)));
  } on QueueException catch (e) {
    messenger.showSnackBar(SnackBar(content: Text(e.message), backgroundColor: Colors.red.shade700));
  }
}

Color statusColor(QStatus s) {
  switch (s) {
    case QStatus.waiting:
      return const Color(0xFF3478F6);
    case QStatus.called:
      return const Color(0xFFD97706);
    case QStatus.serving:
    case QStatus.completed:
      return const Color(0xFF16A34A);
    case QStatus.skipped:
    case QStatus.cancelled:
      return const Color(0xFFDC2626);
  }
}

class StatusChip extends StatelessWidget {
  final QStatus status;
  const StatusChip(this.status, {super.key});

  @override
  Widget build(BuildContext context) {
    final c = statusColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      decoration: BoxDecoration(color: c.withAlpha(36), borderRadius: BorderRadius.circular(99)),
      child: Text(status.label, style: TextStyle(color: c, fontWeight: FontWeight.w700, fontSize: 12)),
    );
  }
}

class SectionTitle extends StatelessWidget {
  final String title;
  final String? subtitle;
  const SectionTitle(this.title, {super.key, this.subtitle});

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.fromLTRB(0, 24, 0, 10),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(title, style: t.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
        if (subtitle != null) Text(subtitle!, style: t.bodyMedium),
      ]),
    );
  }
}

class AppCard extends StatelessWidget {
  final Widget child;
  const AppCard({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 0,
      margin: const EdgeInsets.symmetric(vertical: 6),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: Theme.of(context).dividerColor),
      ),
      child: Padding(padding: const EdgeInsets.all(16), child: child),
    );
  }
}

class EmptyBox extends StatelessWidget {
  final String text;
  const EmptyBox(this.text, {super.key});

  @override
  Widget build(BuildContext context) =>
      AppCard(child: Center(child: Padding(padding: const EdgeInsets.all(12), child: Text(text, textAlign: TextAlign.center))));
}
