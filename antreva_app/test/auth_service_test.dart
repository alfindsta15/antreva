import 'package:antreva_app/services/auth_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late AuthService auth;
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    auth = AuthService();
    await auth.load();
  });

  test('akun demo staf dan admin tersedia', () async {
    await auth.login(AuthService.demoStaffEmail, AuthService.demoStaffPassword);
    expect(auth.isStaff, isTrue);
    await auth.logout();
    await auth.login(AuthService.demoAdminEmail, AuthService.demoAdminPassword);
    expect(auth.current?.role, 'admin');
  });

  test('registrasi membuat pasien, menolak email ganda dan kata sandi pendek', () async {
    await auth.register(name: 'Budi', email: 'Budi@Example.com', phone: '', password: 'rahasia123');
    expect(auth.loggedIn, isTrue);
    expect(auth.isStaff, isFalse);
    expect(auth.current?.email, 'budi@example.com');
    await auth.logout();
    expect(() => auth.register(name: 'Budi 2', email: 'budi@example.com', phone: '', password: 'rahasia123'), throwsA(isA<AuthException>()));
    expect(() => auth.register(name: 'Ani', email: 'ani@example.com', phone: '', password: 'pendek'), throwsA(isA<AuthException>()));
  });

  test('login salah ditolak dan kata sandi tidak disimpan sebagai teks biasa', () async {
    await auth.register(name: 'Budi', email: 'budi@example.com', phone: '', password: 'rahasia123');
    expect(auth.current?.hash, isNot('rahasia123'));
    await auth.logout();
    expect(() => auth.login('budi@example.com', 'salah'), throwsA(isA<AuthException>()));
    await auth.login('budi@example.com', 'rahasia123');
    expect(auth.loggedIn, isTrue);
  });

  test('ubah kata sandi', () async {
    await auth.register(name: 'Budi', email: 'budi@example.com', phone: '', password: 'rahasia123');
    expect(() => auth.changePassword('salah', 'barubaru123'), throwsA(isA<AuthException>()));
    auth.changePassword('rahasia123', 'barubaru123');
    await auth.logout();
    await auth.login('budi@example.com', 'barubaru123');
    expect(auth.loggedIn, isTrue);
  });
}
