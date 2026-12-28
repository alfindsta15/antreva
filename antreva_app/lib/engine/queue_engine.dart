import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../data/clinic.dart';

class QueueException implements Exception {
  final String message;
  QueueException(this.message);
  @override
  String toString() => message;
}

enum QStatus { waiting, called, serving, completed, skipped, cancelled }

extension QStatusX on QStatus {
  String get label => const {
        QStatus.waiting: 'Menunggu',
        QStatus.called: 'Dipanggil',
        QStatus.serving: 'Dilayani',
        QStatus.completed: 'Selesai',
        QStatus.skipped: 'Dilewati',
        QStatus.cancelled: 'Dibatalkan',
      }[this]!;
  bool get active => this == QStatus.waiting || this == QStatus.called || this == QStatus.serving;
}

class Ticket {
  final int id;
  final String cid;
  final int bid, sid, n, ts;
  final String date, disp;
  QStatus st;
  int recall;
  bool arrived;
  int? calledAt, servingAt, completedAt, passedAt;
  String? skipReason, cancelReason;

  Ticket({
    required this.id,
    required this.cid,
    required this.bid,
    required this.sid,
    required this.n,
    required this.ts,
    required this.date,
    required this.disp,
    this.st = QStatus.waiting,
    this.recall = 0,
    this.arrived = false,
  });

  Map<String, dynamic> toJson() => {
        'id': id, 'cid': cid, 'bid': bid, 'sid': sid, 'n': n, 'ts': ts, 'date': date, 'disp': disp,
        'st': st.name, 'recall': recall, 'arrived': arrived, 'calledAt': calledAt, 'servingAt': servingAt,
        'completedAt': completedAt, 'passedAt': passedAt, 'skipReason': skipReason, 'cancelReason': cancelReason,
      };

  factory Ticket.fromJson(Map<String, dynamic> j) => Ticket(
        id: j['id'] as int, cid: j['cid'] as String, bid: j['bid'] as int, sid: j['sid'] as int,
        n: j['n'] as int, ts: j['ts'] as int, date: j['date'] as String, disp: j['disp'] as String,
        st: QStatus.values.byName(j['st'] as String), recall: (j['recall'] as int?) ?? 0,
        arrived: (j['arrived'] as bool?) ?? false,
      )
        ..calledAt = j['calledAt'] as int?
        ..servingAt = j['servingAt'] as int?
        ..completedAt = j['completedAt'] as int?
        ..passedAt = j['passedAt'] as int?
        ..skipReason = j['skipReason'] as String?
        ..cancelReason = j['cancelReason'] as String?;
}

class Appt {
  final int id, bid, sid, start, end;
  final String cid;
  String status; // booked | cancelled
  Appt({required this.id, required this.cid, required this.bid, required this.sid, required this.start, required this.end, this.status = 'booked'});
  Map<String, dynamic> toJson() => {'id': id, 'cid': cid, 'bid': bid, 'sid': sid, 'start': start, 'end': end, 'status': status};
  factory Appt.fromJson(Map<String, dynamic> j) => Appt(
      id: j['id'] as int, cid: (j['cid'] as String?) ?? 'me', bid: j['bid'] as int, sid: j['sid'] as int,
      start: j['start'] as int, end: j['end'] as int, status: j['status'] as String);
}

class AppNotif {
  final int ts;
  final String title, body, uid;
  AppNotif(this.ts, this.title, this.body, this.uid);
  Map<String, dynamic> toJson() => {'ts': ts, 'title': title, 'body': body, 'uid': uid};
  factory AppNotif.fromJson(Map<String, dynamic> j) =>
      AppNotif(j['ts'] as int, j['title'] as String, j['body'] as String, (j['uid'] as String?) ?? 'me');
}

class Tracking {
  final String? current;
  final int ahead, etaMinutes, percent;
  const Tracking(this.current, this.ahead, this.etaMinutes, this.percent);
}

class SlotInfo {
  final int left;
  final bool mine, closed;
  final DateTime start, end;
  const SlotInfo(this.left, this.mine, this.closed, this.start, this.end);
}

/// Mesin antrian lokal (data sementara). Di produksi, logika ini berada di backend Laravel.
class QueueEngine extends ChangeNotifier {
  /// Id pengguna yang sedang login (diatur dari AuthService). 'me' = nilai awal.
  String meId = 'me';
  bool notificationsEnabled = true;
  static const graceMin = 15;
  static const dailyLimit = 60;
  static const capacity = 2;
  static const _key = 'antreva.mobile.v2';

  DateTime Function() now = DateTime.now;
  SharedPreferences? _prefs;

  final List<Ticket> tickets = [];
  final List<Appt> appts = [];
  final List<AppNotif> notifs = [];
  final Map<String, int> counters = {};
  int _nid = 1, _aid = 1, _dummy = 0;

  static const _transitions = <QStatus, List<QStatus>>{
    QStatus.waiting: [QStatus.called, QStatus.cancelled],
    QStatus.called: [QStatus.serving, QStatus.skipped, QStatus.cancelled],
    QStatus.serving: [QStatus.completed],
  };

  // ---------------------------------------------------------------- persistence
  Future<void> load() async {
    try {
      _prefs = await SharedPreferences.getInstance();
      final raw = _prefs!.getString(_key);
      if (raw == null) return;
      final j = jsonDecode(raw) as Map<String, dynamic>;
      tickets.addAll((j['tickets'] as List).map((e) => Ticket.fromJson(e as Map<String, dynamic>)));
      appts.addAll((j['appts'] as List).map((e) => Appt.fromJson(e as Map<String, dynamic>)));
      notifs.addAll((j['notifs'] as List).map((e) => AppNotif.fromJson(e as Map<String, dynamic>)));
      counters.addAll((j['counters'] as Map).map((k, v) => MapEntry(k as String, v as int)));
      _nid = j['nid'] as int;
      _aid = j['aid'] as int;
      _dummy = j['dummy'] as int;
    } catch (_) {
      // data rusak: mulai dari kosong
      tickets.clear();
      appts.clear();
      notifs.clear();
      counters.clear();
    }
  }

  void _save() {
    _prefs?.setString(
        _key,
        jsonEncode({
          'tickets': tickets.map((t) => t.toJson()).toList(),
          'appts': appts.map((a) => a.toJson()).toList(),
          'notifs': notifs.map((n) => n.toJson()).toList(),
          'counters': counters,
          'nid': _nid, 'aid': _aid, 'dummy': _dummy,
        }));
    notifyListeners();
  }

  Future<void> reset() async {
    tickets.clear();
    appts.clear();
    notifs.clear();
    counters.clear();
    _nid = 1;
    _aid = 1;
    _dummy = 0;
    _save();
  }

  // ---------------------------------------------------------------- helpers
  int _ms() => now().millisecondsSinceEpoch;
  String _ymd(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
  String today() => _ymd(now());
  String dayFromNow(int offset) => _ymd(now().add(Duration(days: offset)));
  String clinicCode() => (int.parse(today().replaceAll('-', '')) % 9000 + 1000).toString();

  void _notify(String title, String body) {
    if (!notificationsEnabled) return;
    notifs.insert(0, AppNotif(_ms(), title, body, meId));
    if (notifs.length > 50) notifs.removeLast();
  }

  List<Ticket> todays(int bid, int sid) =>
      tickets.where((t) => t.bid == bid && t.sid == sid && t.date == today()).toList();

  bool isOpenNow(int bid) {
    final jkt = now().toUtc().add(const Duration(hours: 7));
    final r = openingHours[bid]?[jkt.weekday % 7];
    final h = jkt.hour + jkt.minute / 60;
    return r != null && h >= r[0] && h < r[1];
  }

  /// Dipanggil saat pengguna login/logout atau berganti akun.
  void setUser(String? id) {
    meId = id ?? 'me';
    notifyListeners();
  }

  /// Notifikasi push yang diterima saat aplikasi terbuka (lihat PushService).
  void receivePush(String title, String body) {
    _notify(title, body);
    _save();
  }

  void tick() {
    sweep();
    notifyListeners();
  }

  // ---------------------------------------------------------------- tiket
  Ticket issue(String cid, int bid, int sid) {
    if (tickets.any((t) => t.cid == cid && t.sid == sid && t.st.active)) {
      throw QueueException('Anda sudah memiliki antrian aktif untuk layanan ini.');
    }
    final k = '$bid|$sid|${today()}';
    final n = (counters[k] ?? 0) + 1;
    if (n > dailyLimit) throw QueueException('Kuota antrian hari ini sudah penuh.');
    counters[k] = n;
    final p = poliById(sid);
    final t = Ticket(
      id: _nid++, cid: cid, bid: bid, sid: sid, n: n, ts: _ms(), date: today(),
      disp: '${p.prefix}${n.toString().padLeft(3, '0')}',
    );
    tickets.add(t);
    if (cid == meId) _notify('Nomor antrian Anda ${t.disp}', 'Anda wajib datang ke klinik dan check-in sebelum dipanggil.');
    _save();
    return t;
  }

  void _go(Ticket t, QStatus to, [void Function()? apply]) {
    if (!(_transitions[t.st] ?? const []).contains(to)) {
      throw QueueException('Antrian berstatus ${t.st.label} tidak dapat diubah menjadi ${to.label}.');
    }
    apply?.call();
    t.st = to;
  }

  void checkIn(Ticket t, String? code, {bool byStaff = false}) {
    if (t.st != QStatus.waiting) throw QueueException('Check-in hanya untuk antrian yang menunggu.');
    if (t.arrived) throw QueueException('Antrian ini sudah check-in.');
    if (!byStaff && (code ?? '').trim() != clinicCode()) {
      throw QueueException('Kode kehadiran salah. Cek kode di meja pendaftaran klinik.');
    }
    t.arrived = true;
    t.passedAt = null;
    if (t.cid == meId) _notify('Check-in berhasil', 'Anda tercatat hadir di klinik. Tunggu panggilan.');
    _save();
  }

  /// Membatalkan tiket kedaluwarsa dan yang tidak hadir setelah batas toleransi.
  bool sweep() {
    var changed = false;
    final ms = _ms();
    for (final t in List<Ticket>.of(tickets)) {
      if (t.st != QStatus.waiting) continue;
      if (t.date != today()) {
        _go(t, QStatus.cancelled, () => t.cancelReason = 'Kedaluwarsa (hari berganti)');
        changed = true;
      } else if (!t.arrived && t.passedAt != null && ms - t.passedAt! > graceMin * 60000) {
        _go(t, QStatus.cancelled, () => t.cancelReason = 'Tidak hadir saat gilirannya terlewati');
        if (t.cid == meId) _notify('Antrian dibatalkan', 'Nomor ${t.disp} dibatalkan karena Anda tidak hadir.');
        changed = true;
      }
    }
    if (changed) _save();
    return changed;
  }

  Ticket callNext(int bid, int sid) {
    sweep();
    final day = todays(bid, sid);
    if (day.any((t) => t.st == QStatus.called || t.st == QStatus.serving)) {
      throw QueueException('Selesaikan atau lewati antrian yang sedang dipanggil terlebih dahulu.');
    }
    final w = day.where((t) => t.st == QStatus.waiting).toList()..sort((a, b) => a.n.compareTo(b.n));
    if (w.isEmpty) throw QueueException('Tidak ada antrian yang menunggu.');
    final idx = w.indexWhere((t) => t.arrived);
    if (idx < 0) throw QueueException('${w.length} antrian menunggu, tetapi belum ada yang tiba dan check-in di klinik.');
    final t = w[idx];
    _go(t, QStatus.called, () => t.calledAt = _ms());
    for (final x in w) {
      if (!x.arrived && x.n < t.n && x.passedAt == null) {
        x.passedAt = _ms();
        if (x.cid == meId) _notify('Giliran Anda terlewati', 'Check-in dalam $graceMin menit atau nomor ${x.disp} dibatalkan.');
      }
    }
    if (t.cid == meId) _notify('Giliran Anda!', 'Nomor ${t.disp} dipanggil. Silakan menuju loket.');
    final rest = todays(bid, sid).where((x) => x.st == QStatus.waiting).toList()..sort((a, b) => a.n.compareTo(b.n));
    if (rest.isNotEmpty && rest[0].cid == meId) {
      _notify('Giliran Anda berikutnya', rest[0].arrived ? 'Bersiaplah, Anda segera dipanggil.' : 'Segera menuju klinik dan check-in.');
    }
    if (rest.length > 2 && rest[2].cid == meId) {
      _notify(rest[2].arrived ? 'Antrian Anda hampir tiba' : 'Segera berangkat ke klinik', 'Tersisa 2 antrian sebelum ${rest[2].disp}.');
    }
    _save();
    return t;
  }

  void recall(Ticket t) {
    if (t.st != QStatus.called) throw QueueException('Hanya antrian berstatus Dipanggil yang dapat dipanggil ulang.');
    t.recall++;
    if (t.cid == meId) _notify('Anda dipanggil kembali', 'Nomor ${t.disp} dipanggil ulang.');
    _save();
  }

  void skip(Ticket t, String reason) {
    if (reason.trim().length < 3) throw QueueException('Alasan melewati antrian wajib diisi (min. 3 karakter).');
    _go(t, QStatus.skipped, () => t.skipReason = reason.trim());
    _save();
  }

  void start(Ticket t) {
    _go(t, QStatus.serving, () => t.servingAt = _ms());
    _save();
  }

  void complete(Ticket t) {
    _go(t, QStatus.completed, () => t.completedAt = _ms());
    _save();
  }

  void cancel(Ticket t) {
    _go(t, QStatus.cancelled, () => t.cancelReason = 'Dibatalkan oleh pengguna');
    _save();
  }

  void addDummyPatient(int bid, int sid) {
    issue('d${++_dummy}', bid, sid);
  }

  double _avgMinutes(int sid) {
    final d = tickets
        .where((t) => t.sid == sid && t.st == QStatus.completed && t.servingAt != null && t.completedAt != null)
        .toList();
    final recent = d.length > 20 ? d.sublist(d.length - 20) : d;
    final mins = recent.map((t) => (t.completedAt! - t.servingAt!) / 60000).where((m) => m > 0).toList();
    return mins.isEmpty ? poliById(sid).minutes.toDouble() : mins.reduce((a, b) => a + b) / mins.length;
  }

  Tracking track(Ticket t) {
    final all = todays(t.bid, t.sid);
    final running = all.where((x) => x.st == QStatus.called || x.st == QStatus.serving).toList()..sort((a, b) => b.n.compareTo(a.n));
    final finished = all.where((x) => x.st == QStatus.completed).toList()..sort((a, b) => b.n.compareTo(a.n));
    final cur = running.isNotEmpty ? running.first : (finished.isNotEmpty ? finished.first : null);
    final ahead = t.st == QStatus.waiting ? all.where((x) => x.st == QStatus.waiting && x.n < t.n).length : 0;
    final upto = all.where((x) => x.n <= t.n).toList();
    final done = upto.where((x) => x.st == QStatus.completed || x.st == QStatus.skipped || x.st == QStatus.cancelled).length;
    return Tracking(cur?.disp, ahead, (ahead * _avgMinutes(t.sid)).ceil(), upto.isEmpty ? 0 : (done / upto.length * 100).round());
  }

  // ---------------------------------------------------------------- janji temu
  List<String> slotTimes(int bid, String date, int sid) {
    final wd = DateTime.parse('${date}T12:00:00').weekday % 7;
    final r = openingHours[bid]?[wd];
    if (r == null) return [];
    final out = <String>[];
    for (var m = r[0] * 60; m + poliById(sid).minutes <= r[1] * 60; m += 30) {
      out.add('${(m ~/ 60).toString().padLeft(2, '0')}:${(m % 60).toString().padLeft(2, '0')}');
    }
    return out;
  }

  SlotInfo slotInfo(int bid, int sid, String date, String time) {
    final s = DateTime.parse('${date}T$time:00');
    final e = s.add(Duration(minutes: poliById(sid).minutes));
    bool overlaps(Appt a) =>
        a.status == 'booked' && a.start < e.millisecondsSinceEpoch && a.end > s.millisecondsSinceEpoch;
    final used = appts.where((a) => a.bid == bid && a.sid == sid && overlaps(a)).length;
    final mine = appts.any((a) => a.cid == meId && overlaps(a));
    final r = openingHours[bid]?[s.weekday % 7];
    final mins = s.hour * 60 + s.minute;
    final closed = r == null || mins < r[0] * 60 || mins + poliById(sid).minutes > r[1] * 60 || s.isBefore(now());
    return SlotInfo((capacity - used).clamp(0, capacity).toInt(), mine, closed, s, e);
  }

  Appt book(int bid, int sid, String date, String time) {
    final i = slotInfo(bid, sid, date, time);
    if (i.closed) throw QueueException('Waktu sudah lewat atau cabang tutup.');
    if (i.left < 1) throw QueueException('Slot waktu sudah penuh.');
    if (i.mine) throw QueueException('Anda sudah memiliki booking yang bertabrakan.');
    final a = Appt(id: _aid++, cid: meId, bid: bid, sid: sid, start: i.start.millisecondsSinceEpoch, end: i.end.millisecondsSinceEpoch);
    appts.add(a);
    _notify('Booking dikonfirmasi', '${poliById(sid).name} · $date $time');
    _save();
    return a;
  }

  void cancelAppt(Appt a) {
    if (a.status != 'booked') throw QueueException('Booking tidak dapat dibatalkan.');
    a.status = 'cancelled';
    _notify('Booking dibatalkan', poliById(a.sid).name);
    _save();
  }
}
