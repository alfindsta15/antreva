import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../engine/queue_engine.dart';
import '../widgets/common.dart';

class HomeScreen extends StatelessWidget {
  final QueueEngine engine;
  final VoidCallback onTakeTicket;
  const HomeScreen({super.key, required this.engine, required this.onTakeTicket});

  static const _colors = [Color(0xFF3478F6), Color(0xFF0E9AA7), Color(0xFFD6568A), Color(0xFF16A34A), Color(0xFFD97706)];

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return ListView(padding: const EdgeInsets.all(16), children: [
      Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(22),
          image: const DecorationImage(image: AssetImage('assets/images/hero.webp'), fit: BoxFit.cover),
          color: navyFallback,
        ),
        child: Container(
          padding: const EdgeInsets.all(22),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(22),
            gradient: const LinearGradient(
                begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Color(0xE6142B4A), Color(0xA6142B4A)]),
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Chip(label: Text(clinicTagline), backgroundColor: Color(0x33FFFFFF), side: BorderSide.none, labelStyle: TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
            const SizedBox(height: 10),
            Text('Antre dari rumah.\nDatang tepat waktu.',
                style: t.headlineLarge?.copyWith(color: Colors.white, fontWeight: FontWeight.w800, height: 1.1)),
            const SizedBox(height: 12),
            const Text(clinicDesc, style: TextStyle(color: Colors.white)),
            const SizedBox(height: 8),
            const Text('Ambil nomor dari mana saja, lalu datang dan check-in sebelum dipanggil.',
                style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
            const SizedBox(height: 16),
            FilledButton(onPressed: onTakeTicket, child: const Text('Ambil nomor antrian')),
          ]),
        ),
      ),
      const SectionTitle('Cara kerja', subtitle: 'Tiga langkah, tanpa menunggu lama di ruang tunggu.'),
      const _Step('01', 'Ambil nomor dari rumah', 'Pilih cabang dan poli, nomor antrian langsung terbit.'),
      const _Step('02', 'Pantau posisi', 'Lihat nomor berjalan, jumlah antrian di depan, dan estimasi tunggu.'),
      const _Step('03', 'Datang dan check-in', 'Masukkan kode kehadiran di meja pendaftaran agar nomor Anda bisa dipanggil.'),
      const SectionTitle('Poli klinik', subtitle: 'Lima poli dengan nomor antrian terpisah.'),
      for (var i = 0; i < polis.length; i++)
        AppCard(
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Container(
              width: 56,
              height: 56,
              alignment: Alignment.center,
              decoration: BoxDecoration(color: _colors[i % _colors.length], borderRadius: BorderRadius.circular(16)),
              child: Text(polis[i].prefix, style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w800)),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(polis[i].name, style: t.titleMedium?.copyWith(fontWeight: FontWeight.w800)),
                Text('${polis[i].minutes} menit · contoh nomor ${polis[i].prefix}001', style: t.bodySmall),
                const SizedBox(height: 4),
                Text(polis[i].desc),
              ]),
            ),
          ]),
        ),
      const SectionTitle('Dokter', subtitle: 'Nama dokter pada demo ini fiktif.'),
      for (final d in doctors)
        AppCard(
          child: Row(children: [
            CircleAvatar(radius: 26, child: Text(d.initials, style: const TextStyle(fontWeight: FontWeight.w800))),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(d.name, style: t.titleSmall?.copyWith(fontWeight: FontWeight.w800)),
                Text(d.spec),
                Text('Praktik: ${d.days}', style: t.bodySmall),
              ]),
            ),
          ]),
        ),
      const SectionTitle('Cabang dan jam operasional', subtitle: 'Hari libur nasional tutup. Jadwal khusus dapat berubah berdasarkan pengumuman klinik.'),
      for (final b in branches)
        AppCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
              Expanded(child: Text(b.full, style: t.titleSmall?.copyWith(fontWeight: FontWeight.w800))),
              _OpenChip(engine.isOpenNow(b.id)),
            ]),
            Text(b.status, style: t.bodySmall),
            const SizedBox(height: 6),
            Text(b.addr),
            Text('Telepon ${b.tel}', style: t.bodySmall),
            const SizedBox(height: 4),
            Text(b.hours, style: t.bodySmall),
          ]),
        ),
      const SectionTitle('Galeri klinik'),
      SizedBox(
        height: 200,
        child: ListView(scrollDirection: Axis.horizontal, children: const [
          _Photo('galeri-1.webp', 'Ruang tunggu'),
          _Photo('galeri-2.webp', 'Meja pendaftaran'),
          _Photo('galeri-3.webp', 'Ruang periksa'),
          _Photo('galeri-4.webp', 'Pintu masuk'),
        ]),
      ),
      const SectionTitle('Hubungi kami'),
      const AppCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('WhatsApp: $clinicWhatsapp'),
          Text('Email: $clinicEmail'),
        ]),
      ),
      const SizedBox(height: 24),
    ]);
  }
}

const navyFallback = Color(0xFF142B4A);

class _Step extends StatelessWidget {
  final String n, title, body;
  const _Step(this.n, this.title, this.body);

  @override
  Widget build(BuildContext context) => AppCard(
        child: Row(children: [
          Text(n,
              style: TextStyle(
                  fontSize: 44, fontWeight: FontWeight.w800, color: Theme.of(context).colorScheme.primary.withAlpha(70))),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
              Text(body),
            ]),
          ),
        ]),
      );
}

class _OpenChip extends StatelessWidget {
  final bool open;
  const _OpenChip(this.open);

  @override
  Widget build(BuildContext context) {
    final c = open ? const Color(0xFF16A34A) : const Color(0xFFDC2626);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: c.withAlpha(36), borderRadius: BorderRadius.circular(99)),
      child: Text(open ? 'Buka sekarang' : 'Tutup', style: TextStyle(color: c, fontWeight: FontWeight.w700, fontSize: 12)),
    );
  }
}

class _Photo extends StatelessWidget {
  final String file, caption;
  const _Photo(this.file, this.caption);

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(right: 12),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: Stack(children: [
            Image.asset('assets/images/$file', width: 280, height: 200, fit: BoxFit.cover),
            Positioned(
              left: 0,
              right: 0,
              bottom: 0,
              child: Container(
                color: const Color(0x99142B4A),
                padding: const EdgeInsets.all(8),
                child: Text(caption, style: const TextStyle(color: Colors.white, fontSize: 12)),
              ),
            ),
          ]),
        ),
      );
}
