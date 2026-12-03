"use client";

import type { ReactNode } from "react";

export function Loading({ teks = "Memuat…" }: { teks?: string }) {
  return (
    <div className="flex items-center gap-3 rounded-2xl bg-white p-5 text-sm text-slate-600 shadow-sm ring-1 ring-slate-900/5">
      <span className="h-4 w-4 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent" />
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
        <button onClick={cobaLagi} className="mt-3 rounded-xl bg-red-600 px-3 py-1.5 font-medium text-white hover:bg-red-700">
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
      className={`rounded-xl px-3 py-2.5 text-sm ring-1 ring-inset ring-slate-900/5 ${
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
    <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/40 p-4 backdrop-blur-[2px]" onClick={onTutup}>
      <div
        className={`w-full ${lebar} rounded-3xl bg-white p-6 shadow-2xl`}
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
  "mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100";

export function Field({
  label,
  required,
  children,
}: {
  label: string;
  required?: boolean;
  children: ReactNode;
}) {
  return (
    <label className="block text-sm font-medium text-slate-700">
      {label}
      {required && <span className="text-red-500"> *</span>}
      {children}
    </label>
  );
}

/** Judul seksi di dalam form tergrup (Form A): ikon indigo + garis pemisah. */
export function SeksiForm({ judul }: { judul: string }) {
  return (
    <div className="flex items-center gap-2">
      <span className="flex h-6 w-6 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
          <circle cx="12" cy="8" r="4" />
          <path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5" />
        </svg>
      </span>
      <h4 className="text-sm font-semibold text-indigo-900">{judul}</h4>
      <span className="h-px flex-1 bg-slate-200/70" />
    </div>
  );
}

export const btnPrimer =
  "rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/30 transition hover:bg-indigo-700 disabled:opacity-50";
export const btnBiru =
  "rounded-xl bg-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-violet-600/30 transition hover:bg-violet-700 disabled:opacity-50";
export const btnNetral =
  "rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 disabled:opacity-50";
export const btnKecil =
  "rounded-xl border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700 disabled:opacity-50";
export const btnBahaya =
  "rounded-xl border border-red-200 bg-white px-2.5 py-1 text-xs font-medium text-red-700 transition hover:bg-red-50 disabled:opacity-50";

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
