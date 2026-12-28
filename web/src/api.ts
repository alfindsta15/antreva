const BASE = (import.meta.env.VITE_API_URL as string | undefined) || '/api/v1';
const TOKEN_KEY = 'antreva.admin.token';

let token: string | null = null;
let businessId: number | null = null;
try {
  token = localStorage.getItem(TOKEN_KEY);
} catch {
  /* penyimpanan tidak tersedia */
}

export class ApiError extends Error {
  status: number;
  errors: Record<string, string[]>;
  constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export function setToken(value: string | null): void {
  token = value;
  try {
    if (value) localStorage.setItem(TOKEN_KEY, value);
    else localStorage.removeItem(TOKEN_KEY);
  } catch {
    /* abaikan */
  }
}

export const hasToken = (): boolean => token !== null;

/** Super admin memilih klinik yang dikelola; dikirim sebagai ?business_id= pada setiap permintaan. */
export function setBusinessId(id: number | null): void {
  businessId = id;
}

type Method = 'GET' | 'POST' | 'PUT' | 'DELETE';

export async function api<T = unknown>(path: string, options: { method?: Method; body?: unknown } = {}): Promise<T> {
  const url = new URL(BASE + path, window.location.origin);
  if (businessId !== null) url.searchParams.set('business_id', String(businessId));

  let res: Response;
  try {
    res = await fetch(url.toString(), {
      method: options.method ?? 'GET',
      headers: {
        Accept: 'application/json',
        ...(options.body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
    });
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi atau alamat API.', 0);
  }

  let json: { message?: string; errors?: Record<string, string[]>; data?: T } | null = null;
  try {
    json = await res.json();
  } catch {
    /* respons bukan JSON */
  }

  if (res.status === 401 && token) {
    setToken(null);
    window.dispatchEvent(new Event('antreva:unauthorized'));
  }
  if (!res.ok) {
    throw new ApiError(json?.message || `Permintaan gagal (${res.status}).`, res.status, json?.errors ?? {});
  }
  return (json?.data ?? null) as T;
}
