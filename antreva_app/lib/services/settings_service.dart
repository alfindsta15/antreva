import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SettingsService extends ChangeNotifier {
  static const _kTheme = 'antreva.settings.theme';
  static const _kNotif = 'antreva.settings.notif';

  SharedPreferences? _prefs;
  ThemeMode themeMode = ThemeMode.system;
  bool notificationsEnabled = true;

  Future<void> load() async {
    try {
      _prefs = await SharedPreferences.getInstance();
      final t = _prefs!.getString(_kTheme);
      themeMode = ThemeMode.values.firstWhere((m) => m.name == t, orElse: () => ThemeMode.system);
      notificationsEnabled = _prefs!.getBool(_kNotif) ?? true;
    } catch (_) {}
  }

  void setThemeMode(ThemeMode m) {
    themeMode = m;
    _prefs?.setString(_kTheme, m.name);
    notifyListeners();
  }

  void setNotifications(bool v) {
    notificationsEnabled = v;
    _prefs?.setBool(_kNotif, v);
    notifyListeners();
  }
}
