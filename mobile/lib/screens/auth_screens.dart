import 'package:flutter/material.dart';

import '../data/clinic.dart';
import '../services/auth_service.dart';
import '../widgets/common.dart';

class LoginScreen extends StatefulWidget {
  final AuthService auth;
  const LoginScreen({super.key, required this.auth});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _hide = true;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.auth.login(_email.text, _password.text);
    } on AuthException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                Text(clinicName, style: t.headlineMedium?.copyWith(fontWeight: FontWeight.w800), textAlign: TextAlign.center),
                Text(clinicTagline, style: t.bodyLarge, textAlign: TextAlign.center),
                const SizedBox(height: 24),
                TextField(
                  controller: _email,
                  keyboardType: TextInputType.emailAddress,
                  autofillHints: const [AutofillHints.email],
                  decoration: const InputDecoration(labelText: 'Email', border: OutlineInputBorder()),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _password,
                  obscureText: _hide,
                  onSubmitted: (_) => _submit(),
                  decoration: InputDecoration(
                    labelText: 'Kata sandi',
                    border: const OutlineInputBorder(),
                    suffixIcon: IconButton(
                      tooltip: _hide ? 'Tampilkan' : 'Sembunyikan',
                      icon: Icon(_hide ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                      onPressed: () => setState(() => _hide = !_hide),
                    ),
                  ),
                ),
                if (_error != null)
                  Padding(padding: const EdgeInsets.only(top: 10), child: Text(_error!, style: TextStyle(color: Colors.red.shade700))),
                const SizedBox(height: 16),
                FilledButton(onPressed: _busy ? null : _submit, child: Text(_busy ? 'Memproses...' : 'Masuk')),
                TextButton(
                  onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => RegisterScreen(auth: widget.auth))),
                  child: const Text('Belum punya akun? Daftar'),
                ),
                const SizedBox(height: 12),
                const AppCard(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text('Akun demo (data sementara)', style: TextStyle(fontWeight: FontWeight.w800)),
                    SizedBox(height: 4),
                    Text('Staf: ${AuthService.demoStaffEmail} / ${AuthService.demoStaffPassword}'),
                    Text('Admin: ${AuthService.demoAdminEmail} / ${AuthService.demoAdminPassword}'),
                    Text('Pasien: daftar sendiri lewat tombol Daftar.'),
                  ]),
                ),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}

class RegisterScreen extends StatefulWidget {
  final AuthService auth;
  const RegisterScreen({super.key, required this.auth});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    for (final c in [_name, _email, _phone, _password, _confirm]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    if (_password.text != _confirm.text) {
      setState(() => _error = 'Konfirmasi kata sandi tidak sama.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.auth.register(name: _name.text, email: _email.text, phone: _phone.text, password: _password.text);
      if (mounted) Navigator.of(context).pop();
    } on AuthException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    Widget field(TextEditingController c, String label, {bool secret = false, TextInputType? type}) => Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: TextField(
            controller: c,
            obscureText: secret,
            keyboardType: type,
            decoration: InputDecoration(labelText: label, border: const OutlineInputBorder()),
          ),
        );

    return Scaffold(
      appBar: AppBar(title: const Text('Daftar akun pasien')),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        field(_name, 'Nama lengkap'),
        field(_email, 'Email', type: TextInputType.emailAddress),
        field(_phone, 'Nomor WhatsApp (opsional)', type: TextInputType.phone),
        field(_password, 'Kata sandi (min. 8 karakter)', secret: true),
        field(_confirm, 'Ulangi kata sandi', secret: true),
        if (_error != null) Padding(padding: const EdgeInsets.only(bottom: 12), child: Text(_error!, style: TextStyle(color: Colors.red.shade700))),
        FilledButton(onPressed: _busy ? null : _submit, child: Text(_busy ? 'Memproses...' : 'Daftar')),
      ]),
    );
  }
}
