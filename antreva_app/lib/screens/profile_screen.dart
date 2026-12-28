import 'package:flutter/material.dart';

import '../engine/queue_engine.dart';
import '../services/auth_service.dart';
import '../services/push_service.dart';
import '../services/settings_service.dart';
import '../widgets/common.dart';
import 'help_screen.dart';
import 'notification_history_screens.dart';
import 'settings_screen.dart';
import 'staff_screen.dart';

class ProfileScreen extends StatelessWidget {
  final AuthService auth;
  final SettingsService settings;
  final PushService push;
  final QueueEngine engine;
  const ProfileScreen({super.key, required this.auth, required this.settings, required this.push, required this.engine});

  void _open(BuildContext context, Widget page) =>
      Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));

  @override
  Widget build(BuildContext context) {
    final u = auth.current;
    if (u == null) return const SizedBox.shrink();
    final t = Theme.of(context).textTheme;
    return ListView(padding: const EdgeInsets.all(16), children: [
      AppCard(
        child: Row(children: [
          CircleAvatar(radius: 30, child: Text(u.name.isEmpty ? '?' : u.name[0].toUpperCase(), style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800))),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(u.name, style: t.titleLarge?.copyWith(fontWeight: FontWeight.w800)),
              Text(u.email),
              if (u.phone.isNotEmpty) Text(u.phone),
              Text('Peran: ${u.roleLabel}', style: t.bodySmall),
            ]),
          ),
        ]),
      ),
      _Tile(Icons.edit_outlined, 'Ubah profil', () => showDialog<void>(context: context, builder: (_) => _EditProfileDialog(auth: auth))),
      _Tile(Icons.lock_outline, 'Ubah kata sandi', () => showDialog<void>(context: context, builder: (_) => _PasswordDialog(auth: auth))),
      _Tile(Icons.history, 'Riwayat antrian', () => _open(context, _HistoryPage(engine: engine))),
      if (auth.isStaff) _Tile(Icons.badge_outlined, 'Mode staf', () => _open(context, StaffScreen(engine: engine))),
      _Tile(Icons.settings_outlined, 'Pengaturan', () => _open(context, SettingsScreen(settings: settings, push: push))),
      _Tile(Icons.help_outline, 'Pusat bantuan', () => _open(context, const HelpScreen())),
      _Tile(Icons.logout, 'Keluar', () async {
        final ok = await showDialog<bool>(
          context: context,
          builder: (ctx) => AlertDialog(
            title: const Text('Keluar dari akun?'),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
              TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Keluar')),
            ],
          ),
        );
        if (ok == true) {
          if (context.mounted) Navigator.of(context).popUntil((r) => r.isFirst);
          await auth.logout();
        }
      }),
    ]);
  }
}

class _Tile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  const _Tile(this.icon, this.label, this.onTap);

  @override
  Widget build(BuildContext context) => Card(
        elevation: 0,
        margin: const EdgeInsets.symmetric(vertical: 4),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: Theme.of(context).dividerColor)),
        child: ListTile(leading: Icon(icon), title: Text(label), trailing: const Icon(Icons.chevron_right), onTap: onTap),
      );
}

class _HistoryPage extends StatelessWidget {
  final QueueEngine engine;
  const _HistoryPage({required this.engine});

  @override
  Widget build(BuildContext context) => ListenableBuilder(
        listenable: engine,
        builder: (context, _) => Scaffold(appBar: AppBar(title: const Text('Riwayat antrian')), body: HistoryScreen(engine: engine)),
      );
}

class _EditProfileDialog extends StatefulWidget {
  final AuthService auth;
  const _EditProfileDialog({required this.auth});

  @override
  State<_EditProfileDialog> createState() => _EditProfileDialogState();
}

class _EditProfileDialogState extends State<_EditProfileDialog> {
  late final _name = TextEditingController(text: widget.auth.current?.name);
  late final _phone = TextEditingController(text: widget.auth.current?.phone);
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
        title: const Text('Ubah profil'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          TextField(controller: _name, decoration: const InputDecoration(labelText: 'Nama lengkap')),
          TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Nomor WhatsApp')),
          if (_error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(_error!, style: TextStyle(color: Colors.red.shade700))),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
          TextButton(
            onPressed: () {
              try {
                widget.auth.updateProfile(name: _name.text, phone: _phone.text);
                Navigator.pop(context);
              } on AuthException catch (e) {
                setState(() => _error = e.message);
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      );
}

class _PasswordDialog extends StatefulWidget {
  final AuthService auth;
  const _PasswordDialog({required this.auth});

  @override
  State<_PasswordDialog> createState() => _PasswordDialogState();
}

class _PasswordDialogState extends State<_PasswordDialog> {
  final _old = TextEditingController();
  final _new = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _old.dispose();
    _new.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
        title: const Text('Ubah kata sandi'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          TextField(controller: _old, obscureText: true, decoration: const InputDecoration(labelText: 'Kata sandi lama')),
          TextField(controller: _new, obscureText: true, decoration: const InputDecoration(labelText: 'Kata sandi baru (min. 8)')),
          if (_error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(_error!, style: TextStyle(color: Colors.red.shade700))),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
          TextButton(
            onPressed: () {
              try {
                widget.auth.changePassword(_old.text, _new.text);
                Navigator.pop(context);
              } on AuthException catch (e) {
                setState(() => _error = e.message);
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      );
}
