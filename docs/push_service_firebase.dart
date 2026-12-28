// Salin file ini menimpa lib/services/push_service.dart SETELAH mengikuti docs/push-fcm.md
// (flutter pub add firebase_core firebase_messaging, lalu flutterfire configure).
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

class PushService extends ChangeNotifier {
  String? token;
  String status = 'Belum diinisialisasi';

  Future<void> init(void Function(String title, String body) onMessage) async {
    try {
      await Firebase.initializeApp();
      final messaging = FirebaseMessaging.instance;
      final perm = await messaging.requestPermission(); // Android 13+ / iOS meminta izin notifikasi
      token = await messaging.getToken();
      status = 'FCM aktif (izin: ${perm.authorizationStatus.name})';
      FirebaseMessaging.onMessage.listen((m) {
        final n = m.notification;
        if (n != null) onMessage(n.title ?? 'Notifikasi', n.body ?? '');
      });
      messaging.onTokenRefresh.listen((t) {
        token = t;
        notifyListeners();
      });
    } catch (e) {
      status = 'Firebase belum dikonfigurasi: $e';
    }
    notifyListeners();
  }
}
