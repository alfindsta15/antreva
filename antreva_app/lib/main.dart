import 'dart:async';

import 'package:flutter/material.dart';

import 'data/clinic.dart';
import 'engine/queue_engine.dart';
import 'screens/appointment_screen.dart';
import 'screens/auth_screens.dart';
import 'screens/home_screen.dart';
import 'screens/notification_history_screens.dart';
import 'screens/profile_screen.dart';
import 'screens/queue_screen.dart';
import 'screens/staff_screen.dart';
import 'services/auth_service.dart';
import 'services/push_service.dart';
import 'services/settings_service.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final engine = QueueEngine();
  final auth = AuthService();
  final settings = SettingsService();
  final push = PushService();

  await Future.wait([engine.load(), auth.load(), settings.load()]);

  void syncUser() => engine.setUser(auth.current?.id);
  syncUser();
  auth.addListener(syncUser);

  void syncSettings() => engine.notificationsEnabled = settings.notificationsEnabled;
  syncSettings();
  settings.addListener(syncSettings);

  // Jangan menunggu: inisialisasi push bisa lambat atau gagal bila Firebase belum dikonfigurasi.
  unawaited(push.init(engine.receivePush));

  runApp(AntrevaApp(engine: engine, auth: auth, settings: settings, push: push));
}

class AntrevaApp extends StatelessWidget {
  final QueueEngine engine;
  final AuthService auth;
  final SettingsService settings;
  final PushService push;
  const AntrevaApp({super.key, required this.engine, required this.auth, required this.settings, required this.push});

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: Listenable.merge([auth, settings]),
      builder: (context, _) => MaterialApp(
        title: clinicName,
        debugShowCheckedModeBanner: false,
        theme: buildTheme(Brightness.light),
        darkTheme: buildTheme(Brightness.dark),
        themeMode: settings.themeMode,
        home: auth.loggedIn
            ? Shell(engine: engine, auth: auth, settings: settings, push: push)
            : LoginScreen(auth: auth),
      ),
    );
  }
}

class Shell extends StatefulWidget {
  final QueueEngine engine;
  final AuthService auth;
  final SettingsService settings;
  final PushService push;
  const Shell({super.key, required this.engine, required this.auth, required this.settings, required this.push});

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> {
  int _tab = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 5), (_) => widget.engine.tick());
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.engine,
      builder: (context, _) {
        final e = widget.engine;
        final unread = e.notifs.where((n) => n.uid == e.meId).length;
        final pages = <Widget>[
          HomeScreen(engine: e, onTakeTicket: () => setState(() => _tab = 1)),
          QueueScreen(engine: e),
          AppointmentScreen(engine: e),
          NotificationScreen(engine: e),
          ProfileScreen(auth: widget.auth, settings: widget.settings, push: widget.push, engine: e),
        ];
        return Scaffold(
          appBar: AppBar(
            title: Image.asset('assets/images/logo-putih.webp', height: 40, errorBuilder: (_, __, ___) => const Text(clinicName)),
            actions: [
              if (widget.auth.isStaff)
                IconButton(
                  tooltip: 'Mode staf',
                  icon: const Icon(Icons.badge_outlined),
                  onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => StaffScreen(engine: e))),
                ),
            ],
          ),
          body: IndexedStack(index: _tab, children: pages),
          bottomNavigationBar: NavigationBar(
            selectedIndex: _tab,
            onDestinationSelected: (i) => setState(() => _tab = i),
            destinations: [
              const NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home), label: 'Beranda'),
              const NavigationDestination(icon: Icon(Icons.confirmation_number_outlined), selectedIcon: Icon(Icons.confirmation_number), label: 'Antrian'),
              const NavigationDestination(icon: Icon(Icons.event_outlined), selectedIcon: Icon(Icons.event), label: 'Janji'),
              NavigationDestination(
                icon: Badge(isLabelVisible: unread > 0, label: Text('$unread'), child: const Icon(Icons.notifications_outlined)),
                label: 'Notifikasi',
              ),
              const NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Profil'),
            ],
          ),
        );
      },
    );
  }
}
