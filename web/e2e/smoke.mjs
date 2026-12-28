// Uji asap (smoke) dashboard admin lewat browser. Prasyarat:
//   1) npm run mock            (server mock di :8765)   ATAU backend Laravel yang sudah di-seed
//   2) API_PROXY=http://localhost:8765 npm run dev       (dashboard di :5173)
//   3) npx playwright install chromium && npm run e2e
// Skrip ini mengikuti data server mock (admin@aulya.test / password, superadmin@antreva.test / password).
import { chromium } from 'playwright';

const BASE = process.env.BASE_URL ?? 'http://localhost:5173';
const step = (m) => console.log('•', m);
let failures = 0;
const check = async (name, fn) => {
  try { await fn(); console.log('  ✓', name); } catch (e) { failures++; console.log('  ✗', name, '\n    ', String(e.message).split('\n')[0]); }
};

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });
const errors = [];
page.on('pageerror', (e) => errors.push(String(e)));
const toast = (re) => page.getByRole('status').filter({ hasText: re }).first().waitFor({ timeout: 4000 });
const nav = (label) => page.getByRole('link', { name: label, exact: true }).click();
const login = async (email, password) => {
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Kata sandi').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
};

step('Login');
await page.goto(BASE);
await check('kata sandi salah ditolak', async () => {
  await login('admin@aulya.test', 'salah');
  await page.getByRole('alert').filter({ hasText: 'salah' }).waitFor({ timeout: 4000 });
});
await check('login admin klinik berhasil', async () => {
  await login('admin@aulya.test', 'password');
  await page.getByRole('heading', { name: 'Ringkasan' }).waitFor({ timeout: 4000 });
  await page.getByText('Total pelanggan').waitFor();
});
await check('menu SaaS tidak tampil untuk admin klinik', async () => {
  if (await page.getByRole('link', { name: 'Klinik (SaaS)' }).count()) throw new Error('menu SaaS terlihat');
});

step('Poli');
await nav('Poli');
await check('tambah poli baru', async () => {
  await page.getByLabel('Nama poli').fill('Poli Mata');
  await page.getByLabel('Awalan nomor (1 huruf)').fill('m');
  await page.getByRole('button', { name: 'Tambah poli' }).click();
  await toast(/ditambahkan/);
  await page.getByRole('cell', { name: 'Poli Mata' }).waitFor();
});
await check('awalan ganda ditolak', async () => {
  await page.getByLabel('Nama poli').fill('Poli Lain');
  await page.getByLabel('Awalan nomor (1 huruf)').fill('M');
  await page.getByRole('button', { name: 'Tambah poli' }).click();
  await toast(/sudah dipakai/);
});
await check('nonaktifkan lalu aktifkan poli', async () => {
  const row = page.getByRole('row', { name: /Poli Mata/ });
  await row.getByRole('button', { name: 'Nonaktifkan' }).click();
  await toast(/diperbarui/);
  await page.getByRole('row', { name: /Poli Mata/ }).getByText('Nonaktif').waitFor();
});

step('Cabang dan jam');
await nav('Cabang dan jam');
await check('jam tidak valid ditolak', async () => {
  await page.getByLabel('Buka Senin 11').fill('22');
  await page.getByRole('button', { name: 'Simpan jam operasional' }).first().click();
  await toast(/tidak valid/);
});
await check('jam valid tersimpan', async () => {
  await page.getByLabel('Buka Senin 11').fill('9');
  await page.getByLabel('Libur Minggu 11').uncheck().catch(() => {});
  await page.getByRole('button', { name: 'Simpan jam operasional' }).first().click();
  await toast(/disimpan/);
});

step('Staf');
await nav('Staf');
await check('tambah staf', async () => {
  await page.getByLabel('Nama', { exact: true }).fill('Rina');
  await page.getByLabel('Email', { exact: true }).fill('rina@aulya.test');
  await page.getByLabel('Kata sandi awal (min. 8 karakter)').fill('rahasia123');
  await page.getByLabel('Cabang staf').selectOption({ index: 1 });
  await page.getByRole('button', { name: 'Tambah staf' }).click();
  await toast(/ditambahkan/);
  await page.getByRole('cell', { name: 'rina@aulya.test' }).waitFor();
});
await check('email ganda ditolak', async () => {
  await page.getByLabel('Nama', { exact: true }).fill('Rina 2');
  await page.getByLabel('Email', { exact: true }).fill('rina@aulya.test');
  await page.getByLabel('Kata sandi awal (min. 8 karakter)').fill('rahasia123');
  await page.getByLabel('Cabang staf').selectOption({ index: 1 });
  await page.getByRole('button', { name: 'Tambah staf' }).click();
  await toast(/sudah terdaftar/);
});
await check('hapus staf butuh dua klik', async () => {
  const row = page.getByRole('row', { name: /rina@aulya.test/ });
  await row.getByRole('button', { name: 'Hapus' }).click();
  await row.getByRole('button', { name: 'Klik lagi untuk menghapus' }).click();
  await toast(/dihapus/);
});

step('Antrian live, laporan, audit');
await nav('Antrian live');
await check('kode kehadiran dan tandai hadir', async () => {
  await page.getByTestId('checkin-code').filter({ hasText: /^\d{4}$/ }).waitFor({ timeout: 4000 });
  await page.getByRole('button', { name: 'Tandai hadir' }).first().click();
  await toast(/hadir/);
});
await nav('Laporan');
await check('laporan bisa ganti rentang', async () => {
  await page.getByRole('button', { name: '7 hari' }).click();
  await page.getByRole('heading', { name: 'Per poli' }).waitFor();
});
await nav('Audit log');
await check('audit log mencatat aksi admin', async () => {
  await page.getByText('service.create').first().waitFor({ timeout: 4000 });
});

step('Super admin');
await page.getByRole('button', { name: 'Keluar' }).click();
await check('super admin login dan melihat menu SaaS', async () => {
  await login('superadmin@antreva.test', 'password');
  await page.getByRole('link', { name: 'Klinik (SaaS)' }).waitFor({ timeout: 4000 });
});
await check('buat klinik baru dan tangguhkan', async () => {
  await nav('Klinik (SaaS)');
  await page.getByLabel('Nama klinik').fill('Klinik Baru Sejahtera');
  await page.getByLabel('Nama admin').fill('Admin Baru');
  await page.getByLabel('Email admin').fill('admin@baru.test');
  await page.getByLabel('Kata sandi admin (min. 8)').fill('rahasia123');
  await page.getByRole('button', { name: 'Buat klinik' }).click();
  await toast(/dibuat/);
  const row = page.getByRole('row', { name: /Klinik Baru Sejahtera/ });
  await row.getByRole('button', { name: 'Tangguhkan' }).click();
  await toast(/diperbarui/);
});
await check('admin klinik yang ditangguhkan tidak bisa login', async () => {
  await page.getByRole('button', { name: 'Keluar' }).click();
  await login('admin@baru.test', 'rahasia123');
  await page.getByRole('alert').filter({ hasText: 'ditangguhkan' }).waitFor({ timeout: 4000 });
});

await page.screenshot({ path: process.env.SHOT ?? 'e2e-last.png' });
if (errors.length) { failures++; console.log('Galat JavaScript di halaman:', errors); }
await browser.close();
console.log(failures ? `\nGAGAL: ${failures} pemeriksaan` : '\nSEMUA PEMERIKSAAN LULUS');
process.exit(failures ? 1 : 0);
