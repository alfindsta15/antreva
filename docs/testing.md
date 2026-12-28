# Pengujian
Ditulis, **belum dijalankan di mesin pengembang**, kecuali yang ditandai.

- **Dashboard admin React** (`web/`): alur lengkap (login, kelola poli/jam/staf, antrian live, laporan, audit, super admin) **diuji lewat browser otomatis terhadap server mock** (`web/e2e/smoke.mjs`, 18 pemeriksaan lulus saat dibuat). Belum diuji terhadap backend Laravel dan belum dikompilasi dengan Vite/`tsc` (lingkungan pembuatnya tidak memiliki keduanya; bundling diuji dengan esbuild).
- **Demo web** (`web-demo/`): mesin antrian, check-in, toleransi terlewati, booking, konfigurasi admin, laporan. Diuji dengan Node + browser headless.
- **Flutter** (`mobile/test/`): `queue_engine_test.dart`, `auth_service_test.dart`. Jalankan `flutter test`.
- **Backend Laravel**: `AuthTest`, `QueueFlowTest`, `AuthorizationTest`, `AppointmentTest`, `CheckInTest`, `AdminManagementTest`, `QueueConcurrencyTest` (PostgreSQL, 20 proses paralel).
- **Belum ada**: tes widget/navigasi Flutter, tes komponen React (Vitest), tes WebSocket dan FCM.
