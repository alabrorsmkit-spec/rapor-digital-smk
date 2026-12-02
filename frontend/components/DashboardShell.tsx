"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useState, type ReactNode } from "react";
import { api, clearSession, getSession, hrefPeran, LABEL_PERAN } from "@/lib/api";

export interface MenuItem {
  label: string;
  href?: string;
  /** Nama ikon SVG (lihat IKON) yang tampil di kiri label menu. */
  ikon?: string;
  /** Kunci warna ikon (lihat WARNA) — tiap menu punya warna khasnya. */
  warna?: string;
  /** Judul seksi (bukan tautan): pengelompok menu, mis. "Data Master". */
  seksi?: boolean;
  children?: { label: string; href: string; badge?: string; ikon?: string; warna?: string }[];
}

/** Ikon garis 24x24 (gaya Lucide) untuk menu sidebar — Pola A. */
const IKON: Record<string, ReactNode> = {
  beranda: (
    <>
      <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
      <polyline points="9 22 9 12 15 12 15 22" />
    </>
  ),
  grafik: (
    <>
      <path d="M3 3v18h18" />
      <path d="M18 17V9" />
      <path d="M13 17V5" />
      <path d="M8 17v-3" />
    </>
  ),
  kalender: (
    <>
      <rect x="3" y="4" width="18" height="18" rx="2" />
      <path d="M16 2v4" />
      <path d="M8 2v4" />
      <path d="M3 10h18" />
    </>
  ),
  lapisan: (
    <>
      <path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z" />
      <path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65" />
      <path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65" />
    </>
  ),
  buku: (
    <>
      <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
      <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
    </>
  ),
  tas: (
    <>
      <rect x="2" y="7" width="20" height="14" rx="2" />
      <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
    </>
  ),
  orang: (
    <>
      <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
      <circle cx="9" cy="7" r="4" />
      <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
      <path d="M16 3.13a4 4 0 0 1 0 7.75" />
    </>
  ),
  kotak: (
    <>
      <rect x="3" y="3" width="7" height="7" rx="1" />
      <rect x="14" y="3" width="7" height="7" rx="1" />
      <rect x="14" y="14" width="7" height="7" rx="1" />
      <rect x="3" y="14" width="7" height="7" rx="1" />
    </>
  ),
  tautan: (
    <>
      <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
      <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
    </>
  ),
  berkas: (
    <>
      <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
      <path d="M14 2v4a2 2 0 0 0 2 2h4" />
      <path d="M10 9H8" />
      <path d="M16 13H8" />
      <path d="M16 17H8" />
    </>
  ),
  gerigi: (
    <>
      <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
      <circle cx="12" cy="12" r="3" />
    </>
  ),
};

/** Palet warna ikon menu: ubin pastel + ikon jenuh, selaras Gaya B. */
const WARNA: Record<string, { tile: string; teks: string }> = {
  indigo: { tile: "bg-indigo-100", teks: "text-indigo-600" },
  sky: { tile: "bg-sky-100", teks: "text-sky-600" },
  blue: { tile: "bg-blue-100", teks: "text-blue-600" },
  violet: { tile: "bg-violet-100", teks: "text-violet-600" },
  emerald: { tile: "bg-emerald-100", teks: "text-emerald-600" },
  teal: { tile: "bg-teal-100", teks: "text-teal-600" },
  orange: { tile: "bg-orange-100", teks: "text-orange-600" },
  amber: { tile: "bg-amber-100", teks: "text-amber-600" },
  rose: { tile: "bg-rose-100", teks: "text-rose-600" },
  fuchsia: { tile: "bg-fuchsia-100", teks: "text-fuchsia-600" },
  slate: { tile: "bg-slate-200", teks: "text-slate-600" },
};

function warnaDari(kunci?: string): { tile: string; teks: string } {
  return WARNA[kunci ?? "indigo"] ?? WARNA.indigo;
}

function Ikon({ nama, className }: { nama?: string; className?: string }) {
  if (!nama || !IKON[nama]) return null;
  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      className={className ?? "h-[18px] w-[18px] shrink-0"}
      aria-hidden="true"
    >
      {IKON[nama]}
    </svg>
  );
}

/**
 * Kerangka dashboard: sidebar terang + topbar, menu dapat dikelompokkan per seksi.
 * Menu dinamis per peran (admin statis; guru dari kelas-anda —
 * mapel dulu lalu dropdown kelas; wali kelas dari kelas-saya),
 * plus pemilih peran untuk akun multi-peran.
 */
export default function DashboardShell({
  judul,
  menu,
  peranAktif,
  children,
}: {
  judul: string;
  menu: MenuItem[];
  peranAktif: string;
  children: ReactNode;
}) {
  const pathname = usePathname();
  const router = useRouter();
  const [sesi] = useState(() => getSession());
  const [grupBuka, setGrupBuka] = useState<Record<string, boolean>>({});

  const nama = sesi?.user.guru?.nama ?? sesi?.user.name ?? sesi?.user.username ?? "Pengguna";
  const konteksLabel = sesi
    ? `Tahun Ajaran ${sesi.konteks.tahun_ajaran} — ${sesi.konteks.semester === "ganjil" ? "Ganjil" : "Genap"}`
    : "";

  async function keluar() {
    try {
      await api.post("/auth/logout");
    } catch {
      /* token mungkin sudah tidak berlaku — tetap bersihkan sesi lokal */
    }
    clearSession();
    router.replace("/login");
  }

  const aktif = (href?: string) => href !== undefined && pathname === href;

  return (
    <div className="flex min-h-screen bg-[#eef0fa] text-slate-800">
      <aside className="hidden w-72 shrink-0 flex-col border-r border-slate-200/80 bg-white text-slate-600 md:flex">
        <div className="flex items-center gap-3 border-b border-slate-100 px-5 py-5">
          <span className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white shadow-sm shadow-indigo-600/40">R</span>
          <span>
            <span className="block text-base font-bold leading-tight text-slate-900">Rapor Digital SMK</span>
            <span className="block text-xs text-slate-400">SMK IT AL-ABROR</span>
          </span>
        </div>
        <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
          {menu.map((item, i) =>
            item.seksi ? (
              <div
                key={i}
                className="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 first:pt-1"
              >
                {item.label}
              </div>
            ) : item.children ? (
              <div key={i}>
                <button
                  onClick={() => setGrupBuka((g) => ({ ...g, [item.label]: !(g[item.label] ?? true) }))}
                  className="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-sm font-semibold text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-700"
                >
                  <span className="flex min-w-0 items-center gap-3">
                    <span className={`grid h-8 w-8 shrink-0 place-items-center rounded-lg ${warnaDari(item.warna).tile} ${warnaDari(item.warna).teks}`}>
                      <Ikon nama={item.ikon} className="h-[18px] w-[18px]" />
                    </span>
                    <span className="truncate">{item.label}</span>
                  </span>
                  <span className="text-xs">{(grupBuka[item.label] ?? true) ? "▾" : "▸"}</span>
                </button>
                {(grupBuka[item.label] ?? true) &&
                  item.children.map((c) => (
                    <Link
                      key={c.href + c.label}
                      href={c.href}
                      className={`ml-3 flex items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700 ${
                        aktif(c.href) ? "bg-indigo-600 font-semibold text-white shadow-sm shadow-indigo-600/25" : ""
                      }`}
                    >
                      <span className="flex min-w-0 items-center gap-2.5">
                        <Ikon nama={c.ikon} className={`h-4 w-4 shrink-0 ${aktif(c.href) ? "text-white" : warnaDari(c.warna).teks}`} />
                        <span className="truncate">{c.label}</span>
                      </span>
                      {c.badge && <span className="ml-2 shrink-0 text-xs">{c.badge}</span>}
                    </Link>
                  ))}
              </div>
            ) : (
              <Link
                key={i}
                href={item.href ?? "#"}
                className={`flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition hover:bg-indigo-50 hover:text-indigo-700 ${
                  aktif(item.href) ? "bg-indigo-600 font-semibold text-white shadow-sm shadow-indigo-600/25" : ""
                }`}
              >
                <span
                  className={`grid h-8 w-8 shrink-0 place-items-center rounded-lg ${
                    aktif(item.href) ? "bg-white/20 text-white" : `${warnaDari(item.warna).tile} ${warnaDari(item.warna).teks}`
                  }`}
                >
                  <Ikon nama={item.ikon} className="h-[18px] w-[18px]" />
                </span>
                <span className="truncate">{item.label}</span>
              </Link>
            )
          )}
        </nav>
        <div className="border-t border-slate-100 px-5 py-4 text-xs text-slate-400">{konteksLabel}</div>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/70 bg-white/85 px-5 py-3 backdrop-blur">
          <h1 className="truncate text-lg font-semibold text-slate-800">{judul}</h1>
          <div className="flex items-center gap-3 text-sm">
            <span className="hidden text-slate-600 sm:inline">{nama}</span>
            {sesi && sesi.roles.length > 1 ? (
              <select
                value={peranAktif}
                onChange={(e) => router.push(hrefPeran(e.target.value))}
                className="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800 outline-none"
                aria-label="Ganti peran"
              >
                {sesi.roles.map((r) => (
                  <option key={r} value={r}>
                    {LABEL_PERAN[r] ?? r}
                  </option>
                ))}
              </select>
            ) : (
              <span className="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800">
                {LABEL_PERAN[peranAktif] ?? peranAktif}
              </span>
            )}
            <Link href="/profil" className="font-medium text-indigo-700 transition hover:text-indigo-900">
              Profil
            </Link>
            <button onClick={keluar} className="font-medium text-indigo-700 transition hover:text-indigo-900">
              Keluar
            </button>
          </div>
        </header>

        {/* Navigasi layar kecil: sidebar disembunyikan di HP, menu yang sama
            ditampilkan sebagai deretan tautan yang dapat digeser. */}
        <nav className="flex gap-1.5 overflow-x-auto border-b border-slate-200/70 bg-white px-3 py-2 text-slate-600 md:hidden">
          {menu.flatMap((item, i) =>
            item.seksi
              ? [
                  <span key={`s-${i}`} className="shrink-0 px-2 py-1.5 text-xs font-bold uppercase tracking-wide text-slate-400">
                    {item.label}
                  </span>,
                ]
              : item.children
              ? [
                  <span key={`g-${i}`} className="shrink-0 px-2 py-1.5 text-xs font-bold uppercase tracking-wide text-slate-400">
                    {item.label}
                  </span>,
                  ...item.children.map((c) => (
                    <Link
                      key={c.href + c.label}
                      href={c.href}
                      className={`flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-sm ${aktif(c.href) ? "bg-indigo-600 font-semibold text-white" : "bg-indigo-50 text-slate-600"}`}
                    >
                      <Ikon nama={c.ikon} className={`h-4 w-4 shrink-0 ${aktif(c.href) ? "" : warnaDari(c.warna).teks}`} />
                      {c.label}
                    </Link>
                  )),
                ]
              : [
                  <Link
                    key={i}
                    href={item.href ?? "#"}
                    className={`flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-sm ${aktif(item.href) ? "bg-indigo-600 font-semibold text-white" : "bg-indigo-50 text-slate-600"}`}
                  >
                    <Ikon nama={item.ikon} className={`h-4 w-4 shrink-0 ${aktif(item.href) ? "" : warnaDari(item.warna).teks}`} />
                    {item.label}
                  </Link>,
                ]
          )}
        </nav>

        <main className="flex-1 p-5 md:p-7">{children}</main>
      </div>
    </div>
  );
}
