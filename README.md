# ANTREVA — Antrian Digital Klinik (tahap 1: Aulya Medical Center)

_Skip the Waiting. Keep Your Time._

Pasien mengambil nomor antrian **dari jarak jauh**, tetapi **wajib datang dan check-in di klinik** sebelum dipanggil. Tahap 1 melayani satu klinik (Aulya Medical Center, cabang Surabaya dan Sidoarjo, lima poli). Setelah stabil, sistem dikembangkan menjadi SaaS (dijual atau disewakan ke klinik lain).

> **Baca bagian "Status jujur" dulu.** Ada bagian yang sudah diuji, ada yang ditulis tetapi belum pernah dijalankan.

---

## 0. Status jujur

| Bagian | Status |
|---|---|
| `web/` — **dashboard admin React + TypeScript + Tailwind** (ringkasan, antrian live + kode kehadiran, kelola poli, cabang dan jam, staf, laporan, audit, **super admin / klinik SaaS**) | Kode lengkap. **Diuji otomatis di browser terhadap server mock** (`web/mock`): 18 pemeriksaan lulus, tampilan diperiksa di HP dan desktop. **Belum dikompilasi dengan Vite/`tsc`** dan **belum diuji terhadap backend Laravel** |
| `backend-overlay/` — API Laravel: auth, antrian, **aturan wajib hadir (check-in + sweep terjadwal)**, appointment, **CRUD admin (poli/cabang/jam/staf/laporan)**, **super admin (klinik, langganan, suspend)**, push FCM server (opsional) | Kode + tes ditulis, **belum pernah dijalankan** (lingkungan pembuatnya tidak punya PHP) |
| `mobile/` — aplikasi Android (Flutter): login/registrasi, profil, pengaturan, bantuan, beranda, antrian + check-in, janji temu, notifikasi, mode staf | Kode lengkap ditulis, **belum pernah dikompilasi/dijalankan**. Akun dan data **lokal di HP** (demo), **belum tersambung ke backend** |
| `web-demo/index.html` — demo web satu file (pasien, staf, admin) | Dipublikasikan sebagai Artifact; logika diuji dengan Node dan browser headless. Data lokal di browser |
| Push notification | Klien Flutter (opsional, `docs/push-fcm.md`) dan pengirim server (`PushService`) ditulis; **belum pernah dijalankan**. Butuh proyek Firebase Anda |
| iOS | Panduan (`docs/ios.md`), **belum pernah dicoba** (butuh Mac + Xcode) |
| Aplikasi Flutter tersambung ke API (login server, antrian sungguhan, token) | **Belum** |
| Real-time WebSocket (Reverb) | Event dan otorisasi channel ada; **belum dipasang/diuji**. Aplikasi memakai polling/refresh berkala |
| Pembayaran/penagihan otomatis langganan | **Belum** (paket, masa berlaku, dan suspend sudah ada; penagihan manual) |
| Terbit di Play Store / App Store | **Belum**, dan harus dengan akun developer Anda sendiri (Bagian 3) |

Semua nama dokter, nomor telepon, dan email adalah **data dummy**.

---

## 1. Isi paket

```
antreva/
├── README.md                  ← dokumen ini
├── mobile/                    ← aplikasi Android (Flutter): lib/, assets/, test/, pubspec.yaml
├── web/                       ← dashboard admin React + TS + Tailwind (+ server mock dan uji e2e)
├── web-demo/index.html        ← demo web satu file (termasuk dashboard admin)
├── backend-overlay/           ← kode API Laravel (ditimpakan ke proyek Laravel segar)
├── scripts/bootstrap.sh       ← membuat proyek Laravel + memasang kode ANTREVA
├── docker-compose.yml, infra/ ← PostgreSQL, Redis, PHP (opsional)
└── docs/                      ← api.md, database.md, testing.md, deployment.md, clinic-rules.md
```

Alur kerja yang disarankan untuk Anda yang baru memakai Android Studio: **kerjakan Bagian 2 (aplikasi Android) lebih dulu.** Backend (Bagian 4) bisa menyusul.

---

## 2. Menjalankan aplikasi Android (Flutter + Android Studio)

Aplikasi dibuat dengan **Flutter**, bukan Android native. Android Studio dipakai sebagai editor dan untuk emulator Android.

### 2.1 Persiapan komputer
- Windows 10/11 (64-bit) atau macOS. RAM sebaiknya 8 GB atau lebih, ruang disk bebas sekitar 20 GB, dan virtualisasi (Intel VT-x / AMD-V) aktif di BIOS untuk emulator.
- Koneksi internet (unduhan pertama cukup besar: Flutter, Android SDK, Gradle).

### 2.2 Pasang Flutter SDK
1. Ikuti panduan resmi di <https://docs.flutter.dev/get-started/install> untuk sistem operasi Anda dan pilih target **Android**.
2. Windows: ekstrak SDK ke folder tanpa spasi dan tanpa izin khusus, misalnya `C:\src\flutter` (jangan di `Program Files`). Tambahkan `C:\src\flutter\bin` ke variabel lingkungan **Path**, lalu buka ulang terminal.
3. Cek: buka terminal baru dan jalankan
   ```
   flutter --version
   ```

### 2.3 Siapkan Android Studio
1. Buka Android Studio pertama kali dan ikuti **Setup Wizard** (pilih instalasi *Standard*) sampai Android SDK terunduh.
2. Pasang plugin: **Settings/Preferences → Plugins → Marketplace**, cari **Flutter** (otomatis memasang **Dart**), pasang, lalu restart Android Studio.
3. Buka **Settings → Languages & Frameworks → Android SDK**:
   - Tab **SDK Platforms**: centang versi Android terbaru yang ditawarkan.
   - Tab **SDK Tools**: centang **Android SDK Command-line Tools (latest)**, **Android SDK Platform-Tools**, dan **Android Emulator**. Klik Apply.
4. Setujui lisensi:
   ```
   flutter doctor --android-licenses
   ```
   (tekan `y` setiap kali ditanya)
5. Periksa semuanya:
   ```
   flutter doctor
   ```
   Targetnya tanda centang di bagian **Flutter**, **Android toolchain**, dan **Android Studio**. Bagian Chrome/Visual Studio/Xcode boleh diabaikan untuk Android. Kalau ada tanda silang, ikuti pesan yang ditampilkan.

### 2.4 Siapkan perangkat uji (pilih salah satu)
- **Emulator:** Android Studio → **Device Manager → Create Device** → pilih Pixel → pilih system image (Windows/Intel: x86_64; Mac Apple Silicon: ARM64) → Finish → tekan tombol Play.
- **HP asli:** aktifkan *Opsi Pengembang* (ketuk Nomor Build 7 kali), nyalakan *Debugging USB*, sambungkan lewat kabel, dan izinkan debugging di HP. Cek dengan `flutter devices`.

### 2.5 Buat proyek dan salin kode ANTREVA
Folder `mobile/` di paket ini **sengaja tidak berisi** folder `android/` dan `ios/` (dihasilkan Flutter di mesin Anda). Caranya:

1. Buat proyek kosong di lokasi pilihan Anda (di luar folder paket):
   ```
   flutter create --org id.antreva --project-name antreva_app antreva_app
   ```
2. Salin 4 item dari `antreva/mobile/` ke dalam folder `antreva_app` dan **timpa** yang ada:
   - Windows (PowerShell), jalankan dari folder tempat paket diekstrak:
     ```
     Copy-Item -Recurse -Force .\antreva\mobile\lib .\antreva_app\
     Copy-Item -Recurse -Force .\antreva\mobile\assets .\antreva_app\
     Copy-Item -Recurse -Force .\antreva\mobile\test .\antreva_app\
     Copy-Item -Force .\antreva\mobile\pubspec.yaml .\antreva_app\
     Remove-Item .\antreva_app\test\widget_test.dart -ErrorAction SilentlyContinue
     ```
   - macOS/Linux:
     ```
     cp -R antreva/mobile/lib antreva/mobile/assets antreva/mobile/test antreva_app/
     cp antreva/mobile/pubspec.yaml antreva_app/
     rm -f antreva_app/test/widget_test.dart
     ```
   Penghapusan `widget_test.dart` wajib: file bawaan Flutter itu merujuk ke kode yang sudah tidak ada.
3. Di Android Studio pilih **File → Open** lalu buka folder `antreva_app`. Tunggu proses indexing dan Gradle selesai (bisa beberapa menit pada pertama kali).

### 2.6 Jalankan
Di terminal Android Studio (tab **Terminal**) dalam folder `antreva_app`:
```
flutter pub get
flutter analyze
flutter test
flutter run
```
Atau pilih emulator/HP di toolbar atas lalu klik tombol hijau **Run**. Saat aplikasi berjalan, simpan file (Ctrl+S) untuk *hot reload*.

Saat pertama dibuka, aplikasi meminta login. **Akun demo (data sementara):** staf `staff@aulya.test` / `Staf12345`, admin `admin@aulya.test` / `Admin12345`. Pasien: tekan **Daftar** dan buat akun sendiri (kata sandi minimal 8 karakter; disimpan ter-hash di HP).

Yang bisa dicoba di aplikasi:
0. **Login / Daftar / Keluar**, dan tab **Profil**: ubah profil, ubah kata sandi, riwayat antrian, **Pengaturan** (tema sistem/terang/gelap, saklar notifikasi, status dan token push), **Pusat bantuan** (FAQ), serta Mode staf untuk akun staf/admin.
1. **Beranda:** profil klinik, poli, dokter, cabang (status buka/tutup waktu Jakarta), galeri.
2. **Antrian:** pilih cabang dan poli → ambil nomor (mis. `U001`) → lihat nomor berjalan, jumlah di depan, estimasi, dan progres.
3. **Mode staf** (hanya untuk akun staf/admin): ikon lencana di pojok kanan atas atau lewat tab Profil. Di sana ada **kode kehadiran hari ini**. Kembali ke tab Antrian dan masukkan kode itu untuk check-in. Di mode staf: panggil berikutnya, panggil ulang, mulai layanan, selesaikan, lewati (alasan wajib), tandai hadir, tambah pasien dummy.
4. **Janji:** booking menurut jam buka cabang, kapasitas 2 per slot, tanpa tabrakan.
5. **Notifikasi** (tab sendiri) dan **Riwayat** (di Profil).

Data dan akun tersimpan di HP (SharedPreferences) dan terpisah per akun. Di mode staf ada tombol **Reset data demo**.

### 2.7 Membuat file APK untuk dicoba di HP
```
flutter build apk --release
```
Hasil: `build/app/outputs/flutter-apk/app-release.apk`. Salin ke HP dan pasang (izinkan "instal dari sumber tidak dikenal"). APK ini ditandatangani dengan kunci *debug* sehingga **hanya untuk uji coba**, bukan untuk Play Store.

### 2.8 Mengganti nama, ikon, dan ID aplikasi
- **Nama di layar HP:** `android/app/src/main/AndroidManifest.xml`, atribut `android:label`.
- **ID aplikasi** (permanen setelah terbit): `applicationId` di `android/app/build.gradle` atau `build.gradle.kts`, mis. `id.antreva.aulya`. Ubah **sebelum** terbit.
- **Ikon peluncur:** paket `flutter_launcher_icons` (tambahkan sesuai dokumentasinya di pub.dev) dengan ikon persegi 1024×1024 px. Logo `logo-icon.webp` yang Anda kirim terpotong di sisi kanan, jadi kirim ulang versi utuh bila ingin dipakai.

---

### 2.9 Push notification (opsional)
Bawaan: tanpa Firebase agar mudah dibangun. Untuk menyalakan FCM, ikuti **`docs/push-fcm.md`** (buat proyek Firebase, `flutterfire configure`, `flutter pub add firebase_core firebase_messaging`, lalu ganti `lib/services/push_service.dart` dengan `docs/push_service_firebase.dart`). Token perangkat tampil di **Profil → Pengaturan** dan bisa dipakai untuk "Send test message" dari Firebase Console. Pengiriman otomatis dari server belum ada.

### 2.10 iOS
Lihat **`docs/ios.md`** (butuh Mac, Xcode, dan akun Apple Developer untuk iPhone asli/App Store).

## 3. Menerbitkan ke Google Play (ringkas)

Saya tidak bisa melakukan ini untuk Anda: butuh akun developer Anda sendiri.
1. Buat akun **Google Play Console** (biasanya biaya pendaftaran sekali bayar, sekitar US$25, plus verifikasi identitas). Persyaratan akun baru (misalnya masa uji tertutup dengan sejumlah penguji sebelum rilis produksi) **berubah dari waktu ke waktu, cek aturan terbaru** di Play Console.
2. Buat **kunci penandatanganan** (simpan file dan kata sandinya di tempat aman; jangan masuk Git):
   ```
   keytool -genkey -v -keystore upload-keystore.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload
   ```
   Lalu ikuti panduan resmi "Build and release an Android app" di <https://docs.flutter.dev/deployment/android> untuk membuat `key.properties` dan mengonfigurasi `build.gradle`.
3. Bangun paket rilis: `flutter build appbundle --release` → `build/app/outputs/bundle/release/app-release.aab`.
4. Di Play Console: buat aplikasi, isi data toko (deskripsi, tangkapan layar, ikon), **kebijakan privasi** (wajib, apalagi aplikasi kesehatan), formulir *Data safety*, lalu unggah `.aab` ke jalur pengujian dulu sebelum produksi.
5. **Sebelum rilis sungguhan:** aplikasi saat ini memakai data lokal sementara. Rilis publik baru masuk akal setelah tersambung ke backend, ada login, dan data pasien dilindungi.

iOS: butuh Mac, Xcode, dan akun Apple Developer berbayar tahunan. Kode Flutter yang sama bisa dibangun untuk iOS nanti.

---

## 3b. Dashboard admin web (React)

Folder `web/`. Prasyarat: **Node.js 20+** (nodejs.org, pilih LTS).
```
cd web
npm install
npm run mock          # terminal 1: server API tiruan di :8765 (tanpa Laravel)
```
Terminal 2:
```
API_PROXY=http://localhost:8765 npm run dev     # Windows PowerShell: $env:API_PROXY="http://localhost:8765"; npm run dev
```
Buka `http://localhost:5173`. Akun mock: admin klinik `admin@aulya.test` / `password`, super admin `superadmin@antreva.test` / `password`.

Untuk memakai backend Laravel sungguhan: jalankan backend (Bagian 4) lalu `npm run dev` tanpa `API_PROXY` (proxy bawaan ke `http://localhost:8000`). Untuk produksi: `npm run build`, isi `VITE_API_URL` bila API di domain lain, lalu sajikan folder `dist/` dari web server.

Uji otomatis: `npx playwright install chromium`, jalankan mock dan dev server, lalu `npm run e2e`.

Peran: **branch_admin** (ringkasan, laporan, audit), **business_admin** (+ antrian live, poli, cabang dan jam, staf), **super_admin** (+ menu Klinik SaaS: buat klinik penyewa, paket, perpanjang, tangguhkan; memilih klinik yang dikelola dari menu atas).

## 4. Backend Laravel (opsional untuk tahap sekarang)

Kode di `backend-overlay/` adalah API: auth (Sanctum), peran, antrian dengan kunci database, tracking, staf, appointment, notifikasi in-app, ringkasan admin. **Belum pernah dijalankan oleh pembuatnya.**

**Cara termudah di Windows/macOS: Docker Desktop.**
1. Pasang Docker Desktop, lalu di folder `antreva/` jalankan: `docker compose up -d postgres redis`
2. Pasang PHP 8.2+ dan Composer (atau jalankan bootstrap di dalam kontainer PHP).
3. Jalankan:
   ```
   ./scripts/bootstrap.sh
   cd backend
   php artisan serve
   php artisan test
   ```
   `bootstrap.sh` membuat proyek Laravel 11 di `backend/`, memasang Sanctum, menyalin kode ANTREVA, mengatur `.env` untuk PostgreSQL, lalu `migrate --seed`. Di Windows jalankan lewat Git Bash atau WSL.
4. Tes konkurensi (20 proses paralel) butuh PostgreSQL: `DB_CONNECTION=pgsql DB_DATABASE=antreva_test php artisan test --testsuite=Concurrency` (daftarkan folder `tests/Concurrency` sebagai suite di `phpunit.xml`).

Akun seeder (kata sandi `password`, hanya untuk pengembangan): `superadmin@antreva.test`, `admin@aulya.test` (admin klinik), `staff@aulya.test` (Surabaya), `staff2@aulya.test` (Sidoarjo), `customer@antreva.test`. Seeder sudah memakai data Aulya Medical Center (2 cabang, 5 poli, jam buka).

**Scheduler wajib** agar tiket terlewati dibatalkan otomatis: `php artisan schedule:work` (pengembangan) atau cron `* * * * * php artisan schedule:run` (server).

**Push FCM dari server (opsional):** lihat `docs/push-fcm.md` bagian C.

Nanti, saat aplikasi Flutter disambungkan ke backend: dari emulator Android, alamat komputer Anda adalah `http://10.0.2.2:8000` (bukan `localhost`).

Dokumentasi: `docs/api.md`, `docs/database.md`, `docs/testing.md`, `docs/deployment.md`, `docs/clinic-rules.md`.

---

## 5. Aturan klinik yang diterapkan

1. Nomor boleh diambil dari jarak jauh.
2. Nomor hanya bisa dipanggil setelah pasien **check-in** (kode kehadiran harian, atau ditandai hadir oleh staf).
3. Yang dipanggil: nomor terkecil yang sudah hadir.
4. Nomor yang terlewati diberi toleransi 15 menit untuk check-in, lalu otomatis dibatalkan (dihitung tidak hadir).
5. Tiket hari sebelumnya otomatis kedaluwarsa.
6. Pasien yang belum hadir diingatkan berangkat saat posisinya tinggal 2 antrian lagi.

Jam buka (anggapan saya dari data Anda, mohon dikoreksi bila salah): **Surabaya** Senin–Jumat 08.00–21.00, Sabtu 08.00–20.00, Minggu 08.00–14.00. **Sidoarjo** Senin–Sabtu 08.00–20.00, Minggu tutup. Hari libur nasional tutup (baru berupa keterangan teks, belum dihitung otomatis). Pengambilan nomor belum dibatasi jam buka; booking janji temu sudah.

---

## 6. Pemecahan masalah

| Gejala | Penyebab / tindakan |
|---|---|
| `flutter doctor` menandai *cmdline-tools component is missing* | Android Studio → SDK Manager → SDK Tools → centang *Command-line Tools* → Apply; lalu `flutter doctor --android-licenses` |
| `Unable to locate Android SDK` | Android Studio → SDK Manager → salin path "Android SDK Location", lalu `flutter config --android-sdk "<path itu>"` |
| Emulator tidak mau jalan / sangat lambat | Aktifkan virtualisasi di BIOS; di Windows aktifkan *Windows Hypervisor Platform*; pilih system image sesuai arsitektur CPU; atau pakai HP asli |
| Gradle lama/gagal mengunduh | Pastikan internet stabil; ulangi `flutter run`. Setelah unduhan awal, build berikutnya jauh lebih cepat |
| Galat `The named parameter 'initialValue' isn't defined` pada `DropdownButtonFormField` | Flutter Anda lebih lama dari kode ini. Jalankan `flutter upgrade`, atau ganti `initialValue:` menjadi `value:` di 4 file layar |
| Galat `Target of URI doesn't exist: package:antreva_app/...` pada tes | Nama proyek harus `antreva_app` (Langkah 2.5) dan `flutter pub get` sudah dijalankan |
| `flutter test` gagal karena `widget_test.dart` | Hapus `test/widget_test.dart` (Langkah 2.5) |
| Gambar tidak muncul | Pastikan folder `assets/images/` ikut tersalin dan `pubspec.yaml` ber-`assets:` sama seperti di paket, lalu `flutter pub get` dan jalankan ulang penuh (bukan hot reload) |
| Path terlalu panjang di Windows | Simpan proyek di folder pendek, mis. `C:\dev\antreva_app` |
| Pesan *Java/JDK* | Pakai JDK bawaan Android Studio (Settings → Build Tools → Gradle → Gradle JDK), lalu `flutter config --jdk-dir "<folder jbr Android Studio>"` |

Kalau muncul galat lain, kirim **teks lengkap pesan galatnya** (bukan tangkapan layar yang terpotong) ke saya agar bisa diperbaiki.

---

## 7. Peta jalan

1. **Verifikasi:** jalankan tes backend (`php artisan test`), aplikasi Flutter (`flutter test`, `flutter run`), dan dashboard (`npm run dev` + `npm run build`) di mesin Anda; kirim galat ke saya untuk diperbaiki.
2. Sambungkan Flutter ke API (Dio + Riverpod + GoRouter, token di secure storage); login lokal diganti login server.
3. Aturan check-in di backend; Reverb (real-time) dan pengiriman FCM dari server.
4. Uji dashboard React terhadap backend sungguhan; tambah tes komponen (Vitest).
5. **SaaS lanjutan:** penagihan otomatis (payment gateway), pendaftaran mandiri klinik, merek per klinik, domain khusus per klinik. Model jual: sewa bulanan (SaaS) dan/atau lisensi pasang di server pelanggan.

## 8. Keamanan
- Jangan commit `.env`, `*.jks`, `key.properties`, atau kunci API. Folder `.gitignore` sudah menyiapkan `.env`.
- Data demo (akun `password`, kode kehadiran harian) tidak boleh dipakai di produksi.
- Data kesehatan pasien termasuk data pribadi sensitif: sebelum rilis publik, siapkan kebijakan privasi, persetujuan pasien, enkripsi, dan pembatasan akses sesuai peraturan yang berlaku di Indonesia (mis. UU Pelindungan Data Pribadi).
