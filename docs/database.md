# Database (PostgreSQL)
Migrasi: `database/migrations/2026_12_07_00000{1,2,3}_*`.
- **Isolasi nomor antrian**: `queue_counters` unik per `(branch_id, service_id, queue_date)`; baris dikunci `FOR UPDATE` saat alokasi; `queue_tickets` unik per `(branch, service, queue_date, sequence_number)`.
- **Tiket aktif ganda dicegah** oleh partial unique index `queue_tickets_one_active_per_service` (status waiting/called/serving).
- Riwayat transisi: `queue_ticket_events`.
- Notifikasi in-app memakai `app_notifications` (tabel `notifications` bawaan Laravel dibiarkan bebas).
- `users.role_id/business_id/status` tidak mass-assignable.
- Tabel: users, roles, businesses, branches, staff_profiles, services, branch_service, service_schedules, queue_counters, queue_tickets, queue_ticket_events, appointments, app_notifications, devices, reviews, subscriptions, audit_logs.
Catatan: jadwal & kapasitas overlap appointment dicek di aplikasi dengan kunci baris `service_schedules` (bukan exclusion constraint).
