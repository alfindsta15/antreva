# Membangun untuk iOS

Status: **belum pernah dicoba**. Kode Flutter di `mobile/` tidak memakai API khusus Android, jadi seharusnya bisa dibangun untuk iOS, tetapi saya tidak punya Mac untuk memverifikasinya.

## Syarat
- **Mac** (Apple Silicon atau Intel) dengan macOS terbaru yang didukung Xcode, **Xcode** dari App Store, dan **CocoaPods** (`sudo gem install cocoapods` atau `brew install cocoapods`).
- Menjalankan di simulator: gratis. Menjalankan di iPhone asli dan menerbitkan ke App Store: butuh **Apple Developer Program** (berbayar, per tahun).
- Windows tidak bisa membangun iOS.

## Langkah
1. Pastikan proyek `antreva_app` dibuat dengan `flutter create` (folder `ios/` ikut terbuat).
2. `flutter doctor` → bagian **Xcode** harus bercentang. Jalankan `sudo xcodebuild -runFirstLaunch` bila diminta.
3. Simulator: `open -a Simulator`, lalu `flutter run`.
4. iPhone asli: buka `ios/Runner.xcworkspace` di Xcode → target **Runner → Signing & Capabilities** → pilih **Team** (Apple ID Anda) dan ubah **Bundle Identifier** (mis. `id.antreva.aulya`) → colok iPhone → `flutter run`.
5. Rilis: ubah nama tampilan di `ios/Runner/Info.plist` (`CFBundleDisplayName`), siapkan ikon (1024×1024), lalu `flutter build ipa --release` dan unggah lewat Xcode Organizer atau aplikasi Transporter ke **App Store Connect**, uji lewat **TestFlight**, kemudian ajukan review.
6. Push notification iOS: lihat `docs/push-fcm.md` bagian B.

## Hal yang perlu dicek
- Aplikasi kesehatan sering ditinjau lebih ketat: siapkan kebijakan privasi dan jelaskan data apa yang dikumpulkan.
- Aplikasi yang masih memakai data demo lokal sebaiknya tidak diajukan sebagai rilis publik.
