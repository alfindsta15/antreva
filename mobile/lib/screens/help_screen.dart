import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../widgets/common.dart';

class HelpScreen extends StatelessWidget {
  const HelpScreen({super.key});

  static const _faq = <List<String>>[
    ['Bagaimana cara mengambil nomor antrian?', 'Buka tab Antrian, pilih cabang dan poli, lalu tekan "Ambil nomor antrian". Nomor Anda langsung terbit.'],
    ['Apakah saya harus datang ke klinik?', 'Ya. Nomor boleh diambil dari mana saja, tetapi Anda wajib datang dan check-in di klinik sebelum nomor Anda dapat dipanggil.'],
    ['Bagaimana cara check-in?', 'Minta kode kehadiran hari ini di meja pendaftaran, lalu masukkan pada kartu antrian Anda dan tekan "Saya sudah tiba".'],
    ['Apa yang terjadi bila nomor saya terlewati?', 'Bila nomor di belakang Anda dipanggil lebih dulu karena Anda belum hadir, Anda punya waktu 15 menit untuk check-in. Setelah itu nomor dibatalkan dan Anda dapat mengambil nomor baru.'],
    ['Bagaimana membatalkan antrian atau booking?', 'Tekan "Batalkan antrian" pada kartu antrian, atau "Batalkan" pada booking di tab Janji.'],
    ['Kapan klinik buka?', 'Lihat jam operasional tiap cabang di tab Beranda. Hari libur nasional klinik tutup.'],
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pusat bantuan')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        for (final f in _faq)
          Card(
            elevation: 0,
            margin: const EdgeInsets.symmetric(vertical: 4),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: Theme.of(context).dividerColor)),
            child: ExpansionTile(
              title: Text(f[0], style: const TextStyle(fontWeight: FontWeight.w700)),
              childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              expandedAlignment: Alignment.centerLeft,
              children: [Text(f[1])],
            ),
          ),
        const SectionTitle('Butuh bantuan lain?'),
        const AppCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('WhatsApp: $clinicWhatsapp'),
            Text('Email: $clinicEmail'),
          ]),
        ),
      ]),
    );
  }
}
