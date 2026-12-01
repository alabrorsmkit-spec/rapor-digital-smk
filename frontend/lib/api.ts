/**
 * Klien API Rapor Digital SMK.
 * Format respons mengikuti Rancangan Database & API Bab 8:
 * sukses { data, meta }, error { message, errors }.
 */
export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export interface ApiSuccess<T> {
  data: T;
  meta: Record<string, unknown>;
}

export interface ApiError {
  message: string;
  errors: Record<string, string[]>;
}

export async function apiGet<T>(path: string): Promise<T> {
  const res = await fetch(`${API_URL}${path}`, {
    headers: { Accept: "application/json" },
  });
  if (!res.ok) {
    const err = (await res.json().catch(() => null)) as ApiError | null;
    throw new Error(err?.message ?? `Permintaan gagal (${res.status})`);
  }
  const body = (await res.json()) as ApiSuccess<T>;
  return body.data;
}

export interface HealthData {
  status: string;
  app: string;
  version: string;
  database: string;
  timestamp: string;
}

export function getHealth(): Promise<HealthData> {
  return apiGet<HealthData>("/health");
}
