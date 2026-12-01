"use client";

import type { ReactNode } from "react";

export function Loading({ teks = "Memuat…" }: { teks?: string }) {
  return (
    <div className="flex items-center gap-3 rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm">
      <span className="h-4 w-4 animate-spin rounded-full border-2 border-emerald-700 border-t-transparent" />
      {teks}
    </div>
  );
}

export function ErrorBox({ pesan, cobaLagi }: { pesan: string; cobaLagi?: () => void }) {
  return (
    <div className="rounded-2xl bg-red-50 p-5 text-sm text-red-800 shadow-sm">
      <p className="font-semibold">Terjadi kesalahan</p>
      <p className="mt-1">{pesan}</p>
      {cobaLagi && (
        <button onClick={cobaLagi} className="mt-3 rounded-lg bg-red-600 px-3 py-1.5 font-medium text-white hover:bg-red-700">
          Coba lagi
        </button>
      )}
    </div>
  );
}

export function PesanBox({ pesan }: { pesan: { jenis: "sukses" | "gagal"; teks: string } | null }) {
  if (!pesan) return null;
  return (
    <p
      className={`rounded-lg px-3 py-2 text-sm ${
        pesan.jenis === "sukses" ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-800"
      }`}
    >
      {pesan.teks}
    </p>
  );
}

export function Modal({
  judul,
  onTutup,
  children,
  lebar = "max-w-lg",
}: {
  judul: string;
  onTutup: () => void;
  children: ReactNode;
  lebar?: string;
}) {
  return (
    <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4" onClick={onTutup}>
      <div
        className={`w-full ${lebar} rounded-2xl bg-white p-6 shadow-xl`}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="mb-4 flex items-center justify-between">
          <h3 className="text-lg font-semibold">{judul}</h3>
          <button onClick={onTutup} className="rounded px-2 py-1 text-slate-500 hover:bg-slate-100" aria-label="Tutup">
            ✕
          </button>
        </div>
        {children}
      </div>
    </div>
  );
}

export const inputCls =
  "mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100";

export function Field({
  label,
  children,
}: {
  label: string;
  children: ReactNode;
}) {
  return (
    <label className="block text-sm font-medium text-slate-700">
      {label}
      {children}
    </label>
  );
}

export const btnPrimer =
  "rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50";
export const btnBiru =
  "rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50";
export const btnNetral =
  "rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50";
export const btnKecil =
  "rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50";
export const btnBahaya =
  "rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-medium text-red-700 hover:bg-red-50 disabled:opacity-50";

export function Chip({ teks, warna }: { teks: string; warna: "abu" | "kuning" | "hijau" | "biru" | "merah" }) {
  const cls = {
    abu: "bg-slate-100 text-slate-700",
    kuning: "bg-amber-100 text-amber-800",
    hijau: "bg-emerald-100 text-emerald-800",
    biru: "bg-blue-100 text-blue-800",
    merah: "bg-red-100 text-red-800",
  }[warna];
  return <span className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${cls}`}>{teks}</span>;
}

export function warnaStatusKirim(status: string): "abu" | "kuning" | "hijau" | "biru" {
  switch (status) {
    case "terkirim":
    case "sudah_upload":
      return "hijau";
    case "lengkap_belum_dikirim":
      return "biru";
    case "sebagian":
      return "kuning";
    default:
      return "abu";
  }
}
