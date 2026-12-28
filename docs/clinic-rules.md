# Aturan Antrian Klinik (tahap 1: satu klinik)

1. **Ambil nomor jarak jauh**: pasien boleh mengambil nomor dari mana saja.
2. **Wajib hadir**: nomor hanya bisa dipanggil bila pasien sudah *check-in* di klinik. Check-in lewat kode kehadiran harian (ditampilkan di meja pendaftaran; versi produksi: QR dinamis, opsional geofence) atau ditandai hadir oleh staf.
3. **Dipanggil = yang sudah hadir dengan nomor terkecil.** Nomor yang belum hadir tidak menghalangi antrian.
4. **Terlewati**: bila nomor yang lebih besar dipanggil lebih dulu, nomor yang belum hadir diberi batas 15 menit untuk check-in; lewat batas, otomatis dibatalkan (alasan: tidak hadir).
5. Tiket hari sebelumnya yang masih menunggu otomatis kedaluwarsa.
6. Notifikasi "segera berangkat ke klinik" dikirim ke pasien yang belum hadir saat posisinya tinggal 2 antrian lagi.

## Status
- Demo web (`web-demo/index.html`) dan aplikasi Flutter (`mobile/`): aturan 1-6 diterapkan di mesin lokal.
- Backend Laravel: aturan 1-6 **sudah ditulis** (kolom `arrived_at`/`passed_at`, `QueueService::checkIn/callNext/sweep`, endpoint check-in, kode harian `CheckInCode`, perintah `queue:sweep` terjadwal) beserta tes (`CheckInTest`), tetapi **belum pernah dijalankan**.
- Kode kehadiran backend diturunkan dari `APP_KEY` + id cabang + tanggal (tidak disimpan di database).

## SaaS
Batas toleransi (`grace_minutes`) dan kapasitas slot booking (`slot_capacity`) sudah dapat diatur per klinik lewat `businesses.settings`. Kuota harian dan kode kehadiran khusus per klinik belum.
