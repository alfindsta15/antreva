# API v1 (`/api/v1`)

Format sukses: `{success:true, message, data, meta?}`. Error domain: `{success:false, message, errors}`. Validasi bawaan Laravel: 422 (`message`, `errors`). Selalu JSON (`ForceJson`). Di produksi set `APP_DEBUG=false` agar galat 500 tidak membocorkan detail.
Status: 401 belum login · 403 bukan peran/cabang yang sesuai · 404 · 409 konflik (duplikat, transisi tidak valid, slot penuh, belum check-in) · 422 validasi · 429 rate limit.

> Seluruh endpoint di bawah **ditulis tetapi belum pernah dijalankan** terhadap Laravel sungguhan. Dashboard admin telah diuji terhadap server *mock* yang meniru kontrak ini (`web/mock/server.mjs`).

## Publik / autentikasi
| Method | Path | Keterangan |
|---|---|---|
| POST | /auth/register, /auth/login | throttle 10/menit; login ditolak untuk akun nonaktif dan klinik yang ditangguhkan (403) |
| POST | /auth/forgot-password, /auth/reset-password | respons generik |
| POST | /auth/logout · GET /auth/sessions · DELETE /auth/sessions/{id} | manajemen sesi |
| GET/PUT | /me | profil, ganti kata sandi |

## Pasien
| Method | Path | Keterangan |
|---|---|---|
| GET | /providers, /branches, /services | katalog (filter `q`, `category`, `business_id`, `branch_id`) |
| GET/POST | /queues | riwayat · ambil nomor (`branch_id`, `service_id`) |
| GET | /queues/{id}, /queues/{id}/tracking | tracking memuat `arrived`, `must_check_in_before` |
| POST | /queues/{id}/check-in | body `{code}` kode kehadiran harian; 422 bila salah |
| POST | /queues/{id}/cancel | |
| GET/POST | /appointments · POST /appointments/{id}/reschedule, /cancel | |
| GET | /notifications · POST /notifications/{id}/read · POST /devices | token FCM disimpan di `devices` |

## Staf (staff, branch_admin, business_admin, super_admin)
| Method | Path | Keterangan |
|---|---|---|
| GET | /staff/queues?branch_id=&service_id= | antrian aktif hari ini |
| GET | /staff/queues/stats?branch_id= | |
| GET | /staff/checkin-code?branch_id= | kode kehadiran hari ini (tampilkan di meja pendaftaran) |
| POST | /staff/queues/next | memanggil nomor terkecil **yang sudah check-in**; 409 bila belum ada yang tiba |
| POST | /staff/queues/{id}/check-in | tandai hadir |
| POST | /staff/queues/{id}/recall, /skip (reason wajib), /start, /complete | |

## Admin klinik
| Method | Path | Peran |
|---|---|---|
| GET | /admin/overview, /admin/audit-logs, /admin/reports?range=today\|7\|all | branch_admin ke atas |
| GET/PUT | /admin/branches, /admin/branches/{id} | business_admin, super_admin |
| PUT | /admin/branches/{id}/hours | body `{hours: {"0": null, "1": [8,21], ...}}` (0 = Minggu, `null` = libur); menyelaraskan jadwal booking |
| GET/POST | /admin/services · PUT /admin/services/{id} · POST /admin/services/{id}/toggle | awalan unik per klinik, durasi 5-120; awalan tidak bisa diubah bila sudah ada antrian; minimal satu poli aktif |
| GET/POST | /admin/staff · POST /admin/staff/{id}/toggle · DELETE /admin/staff/{id} | menghapus = menonaktifkan akun + mencabut token |

Super admin menambahkan `?business_id=` pada endpoint admin untuk memilih klinik.

## Super admin (SaaS)
| Method | Path | Keterangan |
|---|---|---|
| GET | /superadmin/overview | statistik platform |
| GET/POST | /superadmin/businesses | daftar klinik penyewa · buat klinik + admin + langganan |
| PUT | /superadmin/businesses/{id} | `status` (active/suspended), `plan`, `extend_months` |

## Terjadwal
`php artisan queue:sweep` tiap menit (scheduler): membatalkan tiket kedaluwarsa dan tiket terlewati yang tidak check-in setelah `grace_minutes` (default 15, bisa diubah per klinik di `businesses.settings`).
