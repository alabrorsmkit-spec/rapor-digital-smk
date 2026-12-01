/**
 * Klien API Rapor Digital SMK (Bab 8: sukses { data, meta }, error { message, errors }).
 * Sesi (token Sanctum + konteks Tahun Ajaran/Semester pilihan saat login)
 * disimpan di localStorage; konteks dikirim sebagai header di setiap request.
 */

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export interface SessionUser {
  id: number;
  username: string;
  name: string | null;
  email: string | null;
  guru_id: number | null;
  guru: { id: number; nama: string; nuptk: string } | null;
}

export interface Konteks {
  tahun_ajaran_id: number;
  tahun_ajaran: string;
  semester: "ganjil" | "genap";
}

export interface Session {
  token: string;
  user: SessionUser;
  roles: string[];
  konteks: Konteks;
}

const KUNCI_SESI = "rapor-digital-session";

export function getSession(): Session | null {
  if (typeof window === "undefined") return null;
  try {
    const raw = window.localStorage.getItem(KUNCI_SESI);
    return raw ? (JSON.parse(raw) as Session) : null;
  } catch {
    return null;
  }
}

export function setSession(s: Session): void {
  window.localStorage.setItem(KUNCI_SESI, JSON.stringify(s));
}

export function clearSession(): void {
  window.localStorage.removeItem(KUNCI_SESI);
}

export class ApiError extends Error {
  status: number;
  errors: Record<string, unknown>;

  constructor(status: number, message: string, errors: Record<string, unknown> = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

interface ApiSuccess<T> {
  data: T;
  meta: Record<string, unknown>;
}

async function parse<T>(res: Response): Promise<{ data: T; meta: Record<string, unknown> }> {
  const body = (await res.json().catch(() => null)) as
    | ApiSuccess<T>
    | { message: string; errors: Record<string, unknown> }
    | null;
  if (!res.ok) {
    const err = body as { message?: string; errors?: Record<string, unknown> } | null;
    if (res.status === 401 && typeof window !== "undefined") {
      clearSession();
      if (window.location.pathname !== "/login") window.location.href = "/login";
    }
    throw new ApiError(res.status, err?.message ?? `Permintaan gagal (${res.status})`, err?.errors ?? {});
  }
  const ok = body as ApiSuccess<T>;
  return { data: ok.data, meta: ok.meta ?? {} };
}

function headersDasar(extra?: Record<string, string>): Record<string, string> {
  const s = getSession();
  const h: Record<string, string> = { Accept: "application/json", ...extra };
  if (s) {
    h.Authorization = `Bearer ${s.token}`;
    h["X-Tahun-Ajaran-Id"] = String(s.konteks.tahun_ajaran_id);
    h["X-Semester"] = s.konteks.semester;
  }
  return h;
}

async function request<T>(method: string, path: string, body?: unknown): Promise<T> {
  const res = await fetch(`${API_URL}${path}`, {
    method,
    headers: headersDasar(body !== undefined ? { "Content-Type": "application/json" } : undefined),
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });
  return (await parse<T>(res)).data;
}

async function requestMeta<T>(
  method: string,
  path: string,
  body?: unknown
): Promise<{ data: T; meta: Record<string, unknown> }> {
  const res = await fetch(`${API_URL}${path}`, {
    method,
    headers: headersDasar(body !== undefined ? { "Content-Type": "application/json" } : undefined),
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });
  return parse<T>(res);
}

/** Request publik (tanpa sesi), mis. dropdown konteks di halaman login. */
async function requestPublik<T>(method: string, path: string, body?: unknown): Promise<T> {
  const res = await fetch(`${API_URL}${path}`, {
    method,
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });
  return (await parse<T>(res)).data;
}

export const api = {
  get: <T>(path: string) => request<T>("GET", path),
  getMeta: <T>(path: string) => requestMeta<T>("GET", path),
  post: <T>(path: string, body?: unknown) => request<T>("POST", path, body ?? {}),
  put: <T>(path: string, body?: unknown) => request<T>("PUT", path, body ?? {}),
  del: <T>(path: string) => request<T>("DELETE", path),
  publik: requestPublik,

  async upload<T>(path: string, form: FormData): Promise<T> {
    const res = await fetch(`${API_URL}${path}`, {
      method: "POST",
      headers: headersDasar(),
      body: form,
    });
    return (await parse<T>(res)).data;
  },

  /** Unduh berkas (xlsx/pdf) sebagai blob lalu picu unduhan browser. */
  async download(path: string, namaFile: string): Promise<void> {
    const res = await fetch(`${API_URL}${path}`, { headers: headersDasar() });
    if (!res.ok) {
      const err = (await res.json().catch(() => null)) as { message?: string } | null;
      throw new ApiError(res.status, err?.message ?? `Unduhan gagal (${res.status})`);
    }
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = namaFile;
    a.click();
    URL.revokeObjectURL(url);
  },
};

export interface HealthData {
  status: string;
  database: string;
}

export function getHealth(): Promise<HealthData> {
  return api.publik<HealthData>("GET", "/health");
}

/** Halaman tujuan bawaan per peran (untuk login & ganti peran). */
export function berandaPeran(roles: string[]): string {
  if (roles.includes("admin")) return "/admin";
  if (roles.includes("guru")) return "/guru";
  if (roles.includes("wali_kelas")) return "/wali-kelas";
  return "/login";
}

export const LABEL_PERAN: Record<string, string> = {
  admin: "Admin",
  guru: "Guru",
  wali_kelas: "Wali Kelas",
};

export function hrefPeran(peran: string): string {
  return peran === "admin" ? "/admin" : peran === "guru" ? "/guru" : "/wali-kelas";
}
