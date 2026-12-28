import 'package:flutter/foundation.dart';

/// Versi TANPA Firebase (default, agar proyek mudah dibangun).
/// Untuk mengaktifkan push notification (FCM), ikuti docs/push-fcm.md:
/// file ini diganti dengan docs/push_service_firebase.dart (API-nya sama).
class PushService extends ChangeNotifier {
  String? token;
  String status = 'Belum diaktifkan. Ikuti docs/push-fcm.md untuk menyalakan FCM.';

  Future<void> init(void Function(String title, String body) onMessage) async {}
}
