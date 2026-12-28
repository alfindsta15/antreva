import 'dart:convert';
import 'dart:math';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AuthException implements Exception {
  final String message;
  AuthException(this.message);
  @override
  String toString() => message;
}

class UserAccount {
  final String id, email, role, salt;
  String name, phone, hash;
  UserAccount({
    required this.id,
    required this.email,
    required this.role,
    required this.salt,
    required this.hash,
    required this.name,
    this.phone = '',
  });

  Map<String, dynamic> toJson() =>
      {'id': id, 'email': email, 'role': role, 'salt': salt, 'hash': hash, 'name': name, 'phone': phone};

  factory UserAccount.fromJson(Map<String, dynamic> j) => UserAccount(
        id: j['id'] as String, email: j['email'] as String, role: j['role'] as String,
        salt: j['salt'] as String, hash: j['hash'] as String, name: j['name'] as String,
        phone: (j['phone'] as String?) ?? '',
      );

  String get roleLabel => role == 'admin' ? 'Admin' : role == 'staff' ? 'Staf' : 'Pasien';
}

/// Akun LOKAL untuk demo (tersimpan di HP, kata sandi di-hash dengan salt).
/// Di produksi diganti login ke backend (Laravel Sanctum) dengan token di secure storage.
class AuthService extends ChangeNotifier {
  static const _kUsers = 'antreva.users.v1';
  static const _kSession = 'antreva.session.v1';

  /// Akun demo bawaan (DATA SEMENTARA, jangan dipakai di produksi).
  static const demoStaffEmail = 'staff@aulya.test';
  static const demoStaffPassword = 'Staf12345';
  static const demoAdminEmail = 'admin@aulya.test';
  static const demoAdminPassword = 'Admin12345';

  SharedPreferences? _prefs;
  final List<UserAccount> _users = [];
  UserAccount? current;

  bool get loggedIn => current != null;
  bool get isStaff => current?.role == 'staff' || current?.role == 'admin';

  static String _salt() {
    final r = Random.secure();
    return List.generate(16, (_) => r.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
  }

  static String _hash(String salt, String password) => sha256.convert(utf8.encode('$salt:$password')).toString();

  UserAccount _make(String id, String name, String email, String role, String password, [String phone = '']) {
    final salt = _salt();
    return UserAccount(id: id, email: email.toLowerCase(), role: role, salt: salt, hash: _hash(salt, password), name: name, phone: phone);
  }

  Future<void> load() async {
    try {
      _prefs = await SharedPreferences.getInstance();
      final raw = _prefs!.getString(_kUsers);
      if (raw != null) {
        _users.addAll((jsonDecode(raw) as List).map((e) => UserAccount.fromJson(e as Map<String, dynamic>)));
      }
    } catch (_) {
      _users.clear();
    }
    if (_users.isEmpty) {
      _users.add(_make('u-staff', 'Petugas Loket', demoStaffEmail, 'staff', demoStaffPassword));
      _users.add(_make('u-admin', 'Admin Klinik', demoAdminEmail, 'admin', demoAdminPassword));
      _persist();
    }
    final sid = _prefs?.getString(_kSession);
    if (sid != null) {
      for (final u in _users) {
        if (u.id == sid) current = u;
      }
    }
  }

  void _persist() {
    _prefs?.setString(_kUsers, jsonEncode(_users.map((u) => u.toJson()).toList()));
  }

  static final _emailRe = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');

  Future<void> register({required String name, required String email, required String phone, required String password}) async {
    final e = email.trim().toLowerCase();
    if (name.trim().length < 2) throw AuthException('Nama minimal 2 karakter.');
    if (!_emailRe.hasMatch(e)) throw AuthException('Format email tidak valid.');
    if (password.length < 8) throw AuthException('Kata sandi minimal 8 karakter.');
    if (_users.any((u) => u.email == e)) throw AuthException('Email sudah terdaftar.');
    final u = _make('u-${DateTime.now().millisecondsSinceEpoch}', name.trim(), e, 'customer', password, phone.trim());
    _users.add(u);
    _persist();
    await _startSession(u);
  }

  Future<void> login(String email, String password) async {
    final e = email.trim().toLowerCase();
    UserAccount? found;
    for (final u in _users) {
      if (u.email == e) found = u;
    }
    if (found == null || found.hash != _hash(found.salt, password)) {
      throw AuthException('Email atau kata sandi salah.');
    }
    await _startSession(found);
  }

  Future<void> _startSession(UserAccount u) async {
    current = u;
    await _prefs?.setString(_kSession, u.id);
    notifyListeners();
  }

  Future<void> logout() async {
    current = null;
    await _prefs?.remove(_kSession);
    notifyListeners();
  }

  void updateProfile({required String name, required String phone}) {
    final u = current;
    if (u == null) return;
    if (name.trim().length < 2) throw AuthException('Nama minimal 2 karakter.');
    u.name = name.trim();
    u.phone = phone.trim();
    _persist();
    notifyListeners();
  }

  void changePassword(String oldPassword, String newPassword) {
    final u = current;
    if (u == null) return;
    if (u.hash != _hash(u.salt, oldPassword)) throw AuthException('Kata sandi lama salah.');
    if (newPassword.length < 8) throw AuthException('Kata sandi baru minimal 8 karakter.');
    u.hash = _hash(u.salt, newPassword);
    _persist();
    notifyListeners();
  }
}
