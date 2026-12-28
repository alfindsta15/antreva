import 'package:antreva_app/engine/queue_engine.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  late QueueEngine e;
  setUp(() => e = QueueEngine());

  test('nomor berurutan, berawalan poli, dan terisolasi per poli', () {
    expect(e.issue('me', 11, 101).disp, 'U001');
    expect(e.issue('d1', 11, 101).disp, 'U002');
    expect(e.issue('me', 11, 102).disp, 'G001');
  });

  test('tidak boleh ada dua tiket aktif untuk poli yang sama', () {
    e.issue('me', 11, 101);
    expect(() => e.issue('me', 11, 101), throwsA(isA<QueueException>()));
  });

  test('wajib hadir: tidak bisa dipanggil sebelum check-in, kode salah ditolak', () {
    final a = e.issue('me', 11, 101);
    expect(() => e.callNext(11, 101), throwsA(isA<QueueException>()));
    expect(() => e.checkIn(a, '0000'), throwsA(isA<QueueException>()));
    e.checkIn(a, e.clinicCode());
    expect(e.callNext(11, 101).disp, 'U001');
  });

  test('yang sudah hadir dipanggil lebih dulu; yang terlewati dibatalkan setelah batas waktu', () {
    var clock = DateTime(2026, 12, 8, 9, 0);
    e.now = () => clock;
    final a = e.issue('me', 11, 101);
    final b = e.issue('d1', 11, 101);
    e.checkIn(b, null, byStaff: true);
    expect(e.callNext(11, 101).disp, 'U002');
    expect(a.passedAt, isNotNull);
    clock = clock.add(const Duration(minutes: QueueEngine.graceMin + 1));
    e.sweep();
    expect(a.st, QStatus.cancelled);
  });

  test('alur layanan dan transisi tidak valid', () {
    final a = e.issue('me', 11, 101);
    e.checkIn(a, null, byStaff: true);
    e.callNext(11, 101);
    e.recall(a);
    expect(a.recall, 1);
    expect(() => e.skip(a, ''), throwsA(isA<QueueException>()));
    e.start(a);
    e.complete(a);
    expect(() => e.start(a), throwsA(isA<QueueException>()));
  });

  test('tracking menghitung antrian di depan dan estimasi', () {
    e.issue('d1', 11, 101);
    e.issue('d2', 11, 101);
    final mine = e.issue('me', 11, 101);
    final t = e.track(mine);
    expect(t.ahead, 2);
    expect(t.etaMinutes, 30); // 2 x 15 menit (Poli Umum)
  });

  test('booking: slot penuh, tabrakan, dan batal membebaskan slot', () {
    e.now = () => DateTime(2026, 12, 7, 8, 0);
    const date = '2026-12-08';
    final a = e.book(11, 101, date, '09:00');
    expect(() => e.book(11, 101, date, '09:00'), throwsA(isA<QueueException>())); // bentrok milik sendiri
    expect(e.slotInfo(11, 101, date, '09:00').left, 1);
    e.cancelAppt(a);
    expect(e.slotInfo(11, 101, date, '09:00').left, 2);
    expect(() => e.book(12, 101, '2026-12-13', '09:00'), throwsA(isA<QueueException>())); // Sidoarjo tutup Minggu
  });
}
