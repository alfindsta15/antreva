// DATA DEMO SEMENTARA: seluruh kontak dan nama dokter adalah data dummy.

class Branch {
  final int id;
  final String name, full, status, addr, tel, hours;
  const Branch(this.id, this.name, this.full, this.status, this.addr, this.tel, this.hours);
}

class Poli {
  final int id;
  final String name, prefix, desc;
  final int minutes;
  const Poli(this.id, this.name, this.prefix, this.minutes, this.desc);
}

class Doctor {
  final String name, spec, days;
  const Doctor(this.name, this.spec, this.days);
  String get initials {
    final parts = name.replaceFirst(RegExp(r'^dr\.\s*'), '').split(RegExp(r'[\s,]+')).where((e) => e.isNotEmpty).take(2);
    return parts.map((e) => e[0]).join().toUpperCase();
  }
}

const clinicName = 'Aulya Medical Center';
const clinicTagline = 'Dokter Keluarga';
const clinicDesc =
    'Layanan kesehatan keluarga yang mengutamakan kenyamanan, profesionalisme, dan kemudahan akses pelayanan kesehatan.';
const clinicWhatsapp = '0812-0000-0000 (dummy)';
const clinicEmail = 'halo@aulya-medical.test';

const branches = <Branch>[
  Branch(11, 'Surabaya (Pusat)', 'Aulya Medical Center Surabaya', 'Klinik Pusat',
      'Jl. Arunika Medika No. 18, Surabaya, Jawa Timur', '0812-0000-0000',
      'Senin–Jumat 08.00–21.00 · Sabtu 08.00–20.00 · Minggu 08.00–14.00'),
  Branch(12, 'Sidoarjo', 'Aulya Medical Center Sidoarjo', 'Cabang',
      'Jl. Pahlawan Medika No. 25, Sidoarjo, Jawa Timur', '0812-0000-0001',
      'Senin–Sabtu 08.00–20.00 · Minggu tutup'),
];

const polis = <Poli>[
  Poli(101, 'Poli Umum', 'U', 15, 'Pemeriksaan kesehatan umum, konsultasi penyakit, dan penanganan keluhan sehari-hari.'),
  Poli(102, 'Poli Gigi', 'G', 30, 'Pemeriksaan, konsultasi, dan perawatan kesehatan gigi serta mulut.'),
  Poli(103, 'Poli KIA', 'K', 25, 'Pelayanan kesehatan ibu dan anak, termasuk pemeriksaan kehamilan dan pemantauan tumbuh kembang.'),
  Poli(104, 'Poli Gizi', 'Z', 20, 'Konsultasi gizi dan rekomendasi pola makan sesuai kebutuhan kesehatan.'),
  Poli(105, 'Poli Imunisasi', 'I', 15, 'Pelayanan imunisasi dan konsultasi vaksinasi untuk anak maupun dewasa.'),
];

const doctors = <Doctor>[
  Doctor('dr. Aditya Pratama', 'Dokter Umum', 'Senin, Rabu, Jumat'),
  Doctor('dr. Nadia Putri, Sp.KG', 'Dokter Gigi', 'Selasa, Kamis, Sabtu'),
  Doctor('dr. Maya Anggraini, Sp.A', 'Dokter Spesialis Anak', 'Senin, Kamis, Sabtu'),
  Doctor('dr. Rizky Firmansyah', 'Dokter Umum', 'Selasa, Rabu, Jumat'),
  Doctor('dr. Citra Maharani, S.Gz', 'Ahli Gizi', 'Senin, Rabu, Minggu'),
];

/// Jam buka per cabang: hari (0 = Minggu ... 6 = Sabtu) -> [jam buka, jam tutup].
const Map<int, Map<int, List<int>>> openingHours = {
  11: {0: [8, 14], 1: [8, 21], 2: [8, 21], 3: [8, 21], 4: [8, 21], 5: [8, 21], 6: [8, 20]},
  12: {1: [8, 20], 2: [8, 20], 3: [8, 20], 4: [8, 20], 5: [8, 20], 6: [8, 20]},
};

Branch branchById(int id) => branches.firstWhere((b) => b.id == id);
Poli poliById(int id) => polis.firstWhere((p) => p.id == id);
