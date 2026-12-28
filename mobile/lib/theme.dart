import 'package:flutter/material.dart';

const navy = Color(0xFF142B4A);
const brandBlue = Color(0xFF3478F6);

ThemeData buildTheme(Brightness b) {
  final dark = b == Brightness.dark;
  final scheme = ColorScheme.fromSeed(seedColor: brandBlue, brightness: b).copyWith(primary: brandBlue);
  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: dark ? const Color(0xFF0D1726) : const Color(0xFFF7F9FC),
    appBarTheme: const AppBarTheme(backgroundColor: navy, foregroundColor: Colors.white),
    navigationBarTheme: NavigationBarThemeData(backgroundColor: dark ? const Color(0xFF14233A) : Colors.white),
  );
}
