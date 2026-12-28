# Mengaktifkan Push Notification (Firebase Cloud Messaging)

Status: **kode klien tersedia, belum pernah dijalankan.** Secara bawaan aplikasi memakai `PushService` tanpa Firebase agar proyek mudah dibangun. Langkah di bawah menyalakannya.

## A. Di komputer Anda (Flutter)
1. Buat proyek di <https://console.firebase.google.com> (nama bebas, mis. `antreva-aulya`).
2. Pasang alat Firebase (butuh Node.js dan akun Google):
   ```
   npm install -g firebase-tools
   dart pub global activate flutterfire_cli
   ```
   `firebase login`, lalu di folder proyek Flutter (`antreva_app`):
   ```
   flutterfire configure
   ```
   Pilih proyek Firebase tadi dan platform **android** (dan **ios** bila perlu). Perintah ini membuat `android/app/google-services.json` dan `lib/firebase_options.dart`.
3. Tambah paket (versi terbaru otomatis dipilih):
   ```
   flutter pub add firebase_core firebase_messaging
   ```
4. Ganti isi `lib/services/push_service.dart` dengan isi `docs/push_service_firebase.dart` dari paket ini.
5. `flutter run`. Buka **Profil → Pengaturan**: bagian "Push notification (FCM)" menampilkan status dan **token perangkat**.
6. Uji: Firebase Console → **Engage → Messaging → Create your first campaign → Firebase Notification messages → Send test message**, tempel token tadi. Saat aplikasi di latar belakang, notifikasi muncul di bilah notifikasi HP; saat aplikasi terbuka, muncul di tab Notifikasi.

Android 13+ meminta izin notifikasi saat pertama kali; pilih "Izinkan".

## B. iOS
Push iOS butuh akun Apple Developer berbayar: buat APNs Authentication Key, unggah ke Firebase (Project settings → Cloud Messaging), aktifkan capability **Push Notifications** dan **Background Modes → Remote notifications** di Xcode. Hanya bisa diuji di iPhone fisik.

## C. Pengiriman dari server (kode ditulis, belum dijalankan)
Backend sudah memiliki `PushService` yang dipanggil dari `NotificationService::send`, jadi setiap notifikasi (nomor terbit, giliran berikutnya, dipanggil, terlewati, booking) ikut terkirim ke semua perangkat pasien yang terdaftar di tabel `devices`. Aktif hanya bila:
1. Paket terpasang: `composer require kreait/firebase-php` (di folder `backend/`).
2. Di Firebase Console: **Project settings → Service accounts → Generate new private key**. Simpan file JSON **di server** (mis. `storage/app/firebase.json`), **jangan di Git dan jangan di aplikasi**.
3. Di `.env` backend: `FCM_CREDENTIALS=/path/ke/firebase.json`
4. Aplikasi mendaftarkan token lewat `POST /api/v1/devices` (belum dilakukan aplikasi Flutter karena belum tersambung ke API).

Bila salah satu syarat tidak terpenuhi, `PushService` tidak melakukan apa pun (tidak error).
