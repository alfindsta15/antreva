// Server MOCK untuk mencoba dashboard tanpa backend Laravel. Mengikuti kontrak API di docs/api.md.
// DATA SEMENTARA di memori. Jalankan: npm run mock  (port 8765), lalu: API_PROXY=http://localhost:8765 npm run dev
import http from 'node:http';
import { randomBytes } from 'node:crypto';

const PORT = Number(process.env.PORT ?? 8765);
const today = () => new Date().toISOString().slice(0, 10);
const now = () => new Date().toISOString();

const users = [
  { id: 1, name: 'Super Admin ANTREVA', email: 'superadmin@antreva.test', password: 'password', role: 'super_admin', business_id: null, status: 'active' },
  { id: 2, name: 'Admin Aulya', email: 'admin@aulya.test', password: 'password', role: 'business_admin', business_id: 1, status: 'active' },
  { id: 3, name: 'Pasien Demo', email: 'customer@antreva.test', password: 'password', role: 'customer', business_id: null, status: 'active' },
];
let nextUser = 10, nextService = 6, nextTicket = 100, nextAudit = 1, nextBusiness = 2;
const tokens = new Map();

const businesses = [{ id: 1, name: 'Aulya Medical Center', slug: 'aulya-medical-center', category: 'clinic', status: 'active', plan: 'pro', subscription_status: 'active', subscription_ends_at: new Date(Date.now() + 365 * 864e5).toISOString() }];
const branches = [
  { id: 11, business_id: 1, name: 'Aulya Medical Center Surabaya', address: 'Jl. Arunika Medika No. 18, Surabaya', phone: '0812-0000-0000', status: 'active', timezone: 'Asia/Jakarta', operating_hours: { 0: [8, 14], 1: [8, 21], 2: [8, 21], 3: [8, 21], 4: [8, 21], 5: [8, 21], 6: [8, 20] } },
  { id: 12, business_id: 1, name: 'Aulya Medical Center Sidoarjo', address: 'Jl. Pahlawan Medika No. 25, Sidoarjo', phone: '0812-0000-0001', status: 'active', timezone: 'Asia/Jakarta', operating_hours: { 1: [8, 20], 2: [8, 20], 3: [8, 20], 4: [8, 20], 5: [8, 20], 6: [8, 20] } },
];
const services = [
  [1, 'Poli Umum', 'U', 15], [2, 'Poli Gigi', 'G', 30], [3, 'Poli KIA', 'K', 25], [4, 'Poli Gizi', 'Z', 20], [5, 'Poli Imunisasi', 'I', 15],
].map(([id, name, prefix, d]) => ({ id, business_id: 1, name, prefix, duration_minutes: d, description: null, is_active: true }));
const staff = [{ id: 4, name: 'Petugas Loket Surabaya', email: 'staff@aulya.test', business_id: 1, branch_id: 11, active: true }];
const tickets = [
  { id: 1, branch_id: 11, service_id: 1, display_number: 'U001', status: 'called', arrived: true, queue_date: today(), created_at: now(), recall_count: 0, called_at: now() },
  { id: 2, branch_id: 11, service_id: 1, display_number: 'U002', status: 'waiting', arrived: false, queue_date: today(), created_at: now(), recall_count: 0 },
  { id: 3, branch_id: 11, service_id: 1, display_number: 'U003', status: 'waiting', arrived: true, queue_date: today(), created_at: now(), recall_count: 0 },
];
const audit = [];
const log = (u, action, type, id, biz) => audit.unshift({ id: nextAudit++, actor_id: u.id, business_id: biz ?? u.business_id, action, entity_type: type, entity_id: id, created_at: now() });

const send = (res, status, body) => {
  res.writeHead(status, { 'Content-Type': 'application/json', 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Headers': 'Authorization, Content-Type, Accept', 'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS' });
  res.end(JSON.stringify(body));
};
const ok = (res, data = null, message = '', status = 200) => send(res, status, { success: true, message, data });
const fail = (res, status, message, errors = {}) => send(res, status, { success: false, message, errors });

const noShow = (t) => (t.cancel_reason ?? '').startsWith('Tidak hadir');
const avg = (a) => (a.length ? Math.round((a.reduce((x, y) => x + y, 0) / a.length) * 10) / 10 : 0);
const row = (label, items) => ({
  label, total: items.length, done: items.filter((t) => t.status === 'completed').length,
  cancel: items.filter((t) => t.status === 'cancelled' && !noShow(t)).length, no_show: items.filter(noShow).length,
  avg_wait_minutes: avg(items.filter((t) => t.called_at).map((t) => (Date.parse(t.called_at) - Date.parse(t.created_at)) / 6e4)), avg_service_minutes: 0,
});

const server = http.createServer(async (req, res) => {
  if (req.method === 'OPTIONS') return send(res, 204, {});
  const url = new URL(req.url, 'http://x');
  const path = url.pathname.replace(/^\/api\/v1/, '');
  let body = {};
  if (req.method !== 'GET') {
    const chunks = [];
    for await (const c of req) chunks.push(c);
    try { body = JSON.parse(Buffer.concat(chunks).toString() || '{}'); } catch { return fail(res, 400, 'JSON tidak valid.'); }
  }

  if (req.method === 'POST' && path === '/auth/login') {
    const u = users.find((x) => x.email === body.email);
    if (!u || u.password !== body.password || u.status !== 'active') return fail(res, 401, 'Email atau kata sandi salah.');
    const b = businesses.find((x) => x.id === u.business_id);
    if (b && b.status !== 'active') return fail(res, 403, 'Akun klinik ini sedang ditangguhkan. Hubungi pengelola platform.');
    const token = randomBytes(16).toString('hex');
    tokens.set(token, u.id);
    return ok(res, { token, token_type: 'Bearer', user: pub(u) }, 'Login berhasil.');
  }

  const auth = (req.headers.authorization ?? '').replace('Bearer ', '');
  const me = users.find((u) => u.id === tokens.get(auth));
  if (!me) return fail(res, 401, 'Unauthenticated.');
  const role = (...r) => { if (!r.includes(me.role)) { fail(res, 403, 'Anda tidak memiliki akses ke sumber daya ini.'); return false; } return true; };
  const bizId = () => (me.role === 'super_admin' ? Number(url.searchParams.get('business_id')) || null : me.business_id);
  const ADMIN = ['branch_admin', 'business_admin', 'super_admin'], MANAGE = ['business_admin', 'super_admin'];
  const m = (re) => path.match(re);

  if (path === '/me') return ok(res, pub(me));

  if (path === '/admin/overview') {
    if (!role(...ADMIN)) return;
    const bid = bizId(); const bs = branches.filter((b) => b.business_id === bid).map((b) => b.id);
    const t = tickets.filter((x) => bs.includes(x.branch_id));
    return ok(res, {
      total_customers: new Set(t.map((x) => x.id)).size, active_queues: t.filter((x) => ['waiting', 'called', 'serving'].includes(x.status)).length,
      completed_services: t.filter((x) => x.status === 'completed').length, average_wait_minutes: 0, no_show: t.filter(noShow).length,
      today_by_service: services.filter((s) => s.business_id === bid).map((s) => ({ service_id: s.id, name: s.name, total: t.filter((x) => x.service_id === s.id).length })),
      branch_performance: bs.map((id) => ({ branch_id: id, completed: t.filter((x) => x.branch_id === id && x.status === 'completed').length })),
    });
  }
  if (path === '/admin/audit-logs') { if (!role(...ADMIN)) return; return ok(res, audit.filter((a) => me.role === 'super_admin' || a.business_id === me.business_id).slice(0, 50)); }
  if (path === '/admin/reports') {
    if (!role(...ADMIN)) return;
    const bid = bizId(); const bs = branches.filter((b) => b.business_id === bid); const t = tickets.filter((x) => bs.some((b) => b.id === x.branch_id));
    return ok(res, { range: url.searchParams.get('range') ?? 'today', by_service: services.filter((s) => s.business_id === bid).map((s) => row(s.name, t.filter((x) => x.service_id === s.id))), by_branch: bs.map((b) => row(b.name, t.filter((x) => x.branch_id === b.id))) });
  }

  // ---- kelola cabang
  if (path === '/admin/branches' && req.method === 'GET') { if (!role(...MANAGE)) return; return ok(res, branches.filter((b) => b.business_id === bizId())); }
  let g;
  if ((g = m(/^\/admin\/branches\/(\d+)(\/hours)?$/)) && req.method === 'PUT') {
    if (!role(...MANAGE)) return;
    const b = branches.find((x) => x.id === Number(g[1]));
    if (!b || b.business_id !== bizId()) return fail(res, 404, 'Data tidak ditemukan.');
    if (g[2]) {
      const out = {};
      for (let wd = 0; wd < 7; wd++) {
        const r = body.hours?.[wd]; if (r == null) continue;
        const [o, c] = r.map(Number);
        if (!Number.isInteger(o) || !Number.isInteger(c) || o < 0 || c > 24 || o >= c) return fail(res, 422, `Jam hari ke-${wd} tidak valid (buka harus lebih awal dari tutup, 0 sampai 24).`);
        out[wd] = [o, c];
      }
      b.operating_hours = out; log(me, 'branch.hours', 'branch', b.id, b.business_id); return ok(res, b, 'Jam operasional disimpan.');
    }
    if (body.name !== undefined && String(body.name).length < 3) return fail(res, 422, 'Nama cabang minimal 3 karakter.');
    Object.assign(b, ['name', 'address', 'phone'].reduce((a, k) => (body[k] !== undefined ? { ...a, [k]: body[k] } : a), {}));
    log(me, 'branch.update', 'branch', b.id, b.business_id); return ok(res, b, 'Cabang diperbarui.');
  }

  // ---- kelola poli
  if (path === '/admin/services' && req.method === 'GET') { if (!role(...MANAGE)) return; return ok(res, services.filter((s) => s.business_id === bizId()).map(pubS)); }
  const validate = (bid, ignore) => {
    const name = String(body.name ?? '').trim(), prefix = String(body.prefix ?? '').toUpperCase(), d = Number(body.duration_minutes);
    if (name.length < 3) return 'Nama poli minimal 3 karakter.';
    if (!/^[A-Z]$/.test(prefix)) return 'Awalan nomor harus 1 huruf A-Z.';
    if (!Number.isInteger(d) || d < 5 || d > 120) return 'Durasi harus 5 sampai 120 menit.';
    const others = services.filter((s) => s.business_id === bid && s.id !== ignore);
    if (others.some((s) => s.prefix === prefix)) return `Awalan ${prefix} sudah dipakai poli lain.`;
    if (others.some((s) => s.name.toLowerCase() === name.toLowerCase())) return 'Nama poli sudah ada.';
    return { name, prefix, duration_minutes: d, description: body.description ?? null };
  };
  if (path === '/admin/services' && req.method === 'POST') {
    if (!role(...MANAGE)) return; const v = validate(bizId(), null); if (typeof v === 'string') return fail(res, 422, v);
    const s = { id: nextService++, business_id: bizId(), is_active: true, ...v }; services.push(s); log(me, 'service.create', 'service', s.id); return ok(res, pubS(s), 'Poli ditambahkan.', 201);
  }
  if ((g = m(/^\/admin\/services\/(\d+)(\/toggle)?$/)) && ['PUT', 'POST'].includes(req.method)) {
    if (!role(...MANAGE)) return; const s = services.find((x) => x.id === Number(g[1]));
    if (!s || s.business_id !== bizId()) return fail(res, 404, 'Data tidak ditemukan.');
    if (g[2]) {
      if (s.is_active) {
        if (services.filter((x) => x.business_id === s.business_id && x.is_active).length <= 1) return fail(res, 409, 'Minimal satu poli harus aktif.');
        if (tickets.some((t) => t.service_id === s.id && ['waiting', 'called', 'serving'].includes(t.status))) return fail(res, 409, 'Masih ada antrian aktif di poli ini.');
      }
      s.is_active = !s.is_active; log(me, s.is_active ? 'service.activate' : 'service.deactivate', 'service', s.id); return ok(res, pubS(s), 'Status poli diperbarui.');
    }
    const v = validate(s.business_id, s.id); if (typeof v === 'string') return fail(res, 422, v);
    if (v.prefix !== s.prefix && tickets.some((t) => t.service_id === s.id)) return fail(res, 409, 'Awalan tidak dapat diubah karena poli ini sudah memiliki antrian.');
    Object.assign(s, v); log(me, 'service.update', 'service', s.id); return ok(res, pubS(s), 'Poli diperbarui.');
  }

  // ---- staf
  if (path === '/admin/staff' && req.method === 'GET') { if (!role(...MANAGE)) return; return ok(res, staff.filter((s) => s.business_id === bizId())); }
  if (path === '/admin/staff' && req.method === 'POST') {
    if (!role(...MANAGE)) return;
    if (String(body.name ?? '').trim().length < 2) return fail(res, 422, 'Nama staf minimal 2 karakter.');
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(body.email ?? '')) return fail(res, 422, 'Format email tidak valid.');
    if (String(body.password ?? '').length < 8) return fail(res, 422, 'Kata sandi minimal 8 karakter.');
    if (users.some((u) => u.email === String(body.email).toLowerCase())) return fail(res, 422, 'Email sudah terdaftar.');
    const br = branches.find((b) => b.id === Number(body.branch_id)); if (!br || br.business_id !== bizId()) return fail(res, 404, 'Data tidak ditemukan.');
    const u = { id: nextUser++, name: body.name.trim(), email: body.email.toLowerCase(), password: body.password, role: 'staff', business_id: bizId(), status: 'active' };
    users.push(u); const s = { id: u.id, name: u.name, email: u.email, business_id: u.business_id, branch_id: br.id, active: true }; staff.push(s); log(me, 'staff.create', 'user', u.id); return ok(res, s, 'Staf ditambahkan.', 201);
  }
  if ((g = m(/^\/admin\/staff\/(\d+)(\/toggle)?$/))) {
    if (!role(...MANAGE)) return; const s = staff.find((x) => x.id === Number(g[1])); const u = users.find((x) => x.id === Number(g[1]));
    if (!s || s.business_id !== bizId()) return fail(res, 404, 'Data tidak ditemukan.');
    if (req.method === 'DELETE') { s.active = false; u.status = 'inactive'; log(me, 'staff.remove', 'user', s.id); return ok(res, null, 'Staf dihapus.'); }
    s.active = !s.active; u.status = s.active ? 'active' : 'inactive'; log(me, s.active ? 'staff.activate' : 'staff.deactivate', 'user', s.id); return ok(res, s, 'Status staf diperbarui.');
  }

  // ---- antrian (untuk halaman Antrian live)
  if (path === '/staff/queues' && req.method === 'GET') {
    if (!role('staff', ...ADMIN)) return;
    const b = Number(url.searchParams.get('branch_id')), sv = Number(url.searchParams.get('service_id')) || null;
    return ok(res, tickets.filter((t) => t.branch_id === b && (!sv || t.service_id === sv) && ['waiting', 'called', 'serving'].includes(t.status)));
  }
  if (path === '/staff/checkin-code') { if (!role('staff', ...ADMIN)) return; const id = Number(url.searchParams.get('branch_id')); return ok(res, { code: String((Number(today().replaceAll('-', '')) + id * 7) % 9000 + 1000), date: today() }); }
  if ((g = m(/^\/staff\/queues\/(\d+)\/check-in$/)) && req.method === 'POST') {
    if (!role('staff', ...ADMIN)) return; const t = tickets.find((x) => x.id === Number(g[1])); if (!t) return fail(res, 404, 'Data tidak ditemukan.');
    if (t.status !== 'waiting') return fail(res, 409, 'Check-in hanya untuk antrian yang menunggu.'); if (t.arrived) return fail(res, 409, 'Antrian ini sudah check-in.');
    t.arrived = true; return ok(res, t, 'Pasien ditandai hadir.');
  }

  // ---- super admin
  if (path.startsWith('/superadmin')) {
    if (!role('super_admin')) return;
    if (path === '/superadmin/overview') return ok(res, { businesses: businesses.length, active_businesses: businesses.filter((b) => b.status === 'active').length, tickets_today: tickets.length, users: users.length });
    if (path === '/superadmin/businesses' && req.method === 'GET') return ok(res, businesses.map((b) => ({ ...b, branches: branches.filter((x) => x.business_id === b.id).length })));
    if (path === '/superadmin/businesses' && req.method === 'POST') {
      if (String(body.name ?? '').length < 3) return fail(res, 422, 'Nama klinik minimal 3 karakter.');
      if (users.some((u) => u.email === body.admin_email)) return fail(res, 422, 'Email admin sudah terdaftar.');
      const b = { id: nextBusiness++, name: body.name, slug: body.name.toLowerCase().replace(/\W+/g, '-'), category: body.category, status: 'active', plan: body.plan, subscription_status: 'active', subscription_ends_at: new Date(Date.now() + 30 * 864e5).toISOString() };
      businesses.push(b); users.push({ id: nextUser++, name: body.admin_name, email: body.admin_email, password: body.admin_password, role: 'business_admin', business_id: b.id, status: 'active' });
      log(me, 'business.create', 'business', b.id, b.id); return ok(res, { id: b.id, slug: b.slug }, 'Klinik dibuat.', 201);
    }
    if ((g = m(/^\/superadmin\/businesses\/(\d+)$/)) && req.method === 'PUT') {
      const b = businesses.find((x) => x.id === Number(g[1])); if (!b) return fail(res, 404, 'Data tidak ditemukan.');
      if (body.status) b.status = body.status; if (body.name) b.name = body.name;
      if (body.extend_months) b.subscription_ends_at = new Date(Date.parse(b.subscription_ends_at) + body.extend_months * 30 * 864e5).toISOString();
      log(me, 'business.update', 'business', b.id, b.id); return ok(res, null, 'Klinik diperbarui.');
    }
  }
  return fail(res, 404, 'Endpoint tidak ditemukan.');
});

const pub = (u) => ({ id: u.id, name: u.name, email: u.email, role: u.role, business_id: u.business_id });
const pubS = (s) => ({ id: s.id, name: s.name, prefix: s.prefix, duration_minutes: s.duration_minutes, description: s.description, is_active: s.is_active });

server.listen(PORT, () => console.log(`Mock API ANTREVA di http://localhost:${PORT}/api/v1  (admin@aulya.test / password, superadmin@antreva.test / password)`));
