import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../services/push_service.dart';
import '../services/settings_service.dart';
import '../widgets/common.dart';

class SettingsScreen extends StatelessWidget {
  final SettingsService settings;
  final PushService push;
  const SettingsScreen({super.key, required this.settings, required this.push});

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: Listenable.merge([settings, push]),
      builder: (context, _) => Scaffold(
        appBar: AppBar(title: const Text('Pengaturan')),
        body: ListView(padding: const EdgeInsets.all(16), children: [
          AppCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('Tampilan', style: TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 10),
              SegmentedButton<ThemeMode>(
                segments: const [
                  ButtonSegment(value: ThemeMode.system, label: Text('Sistem')),
                  ButtonSegment(value: ThemeMode.light, label: Text('Terang')),
                  ButtonSegment(value: ThemeMode.dark, label: Text('Gelap')),
                ],
                selected: {settings.themeMode},
                onSelectionChanged: (s) => settings.setThemeMode(s.first),
              ),
            ]),
          ),
          AppCard(
            child: SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Notifikasi di aplikasi', style: TextStyle(fontWeight: FontWeight.w800)),
              subtitle: const Text('Nomor terbit, giliran berikutnya, dipanggil, dan pengingat booking.'),
              value: settings.notificationsEnabled,
              onChanged: settings.setNotifications,
            ),
          ),
          AppCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('Push notification (FCM)', style: TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              Text(push.status),
              if (push.token != null) ...[
                const SizedBox(height: 8),
                SelectableText(push.token!, style: const TextStyle(fontSize: 12)),
                TextButton(
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: push.token!));
                    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Token disalin')));
                  },
                  child: const Text('Salin token'),
                ),
              ],
            ]),
          ),
          const AppCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Tentang', style: TextStyle(fontWeight: FontWeight.w800)),
              SizedBox(height: 6),
              Text('ANTREVA versi 0.2.0'),
              Text('Data antrian dan akun saat ini tersimpan lokal di HP (demo). Belum tersambung ke server.'),
            ]),
          ),
        ]),
      ),
    );
  }
}
