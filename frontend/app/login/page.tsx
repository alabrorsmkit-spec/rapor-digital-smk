"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { api, berandaPeran, getSession, setSession, type Konteks, type Session, type SessionUser } from "@/lib/api";

const FITUR = [
  { judul: "Rapor Digital", isi: "Nilai Kurikulum Merdeka terhitung otomatis" },
  { judul: "Data Peserta Didik", isi: "Data siswa Kelas X, XI, dan XII terpusat" },
  { judul: "Analisis Perkembangan", isi: "Rekap nilai dan capaian kompetensi per siswa" },
  { judul: "Aman & Terpercaya", isi: "Nilai terkunci setelah dikirim, perubahan tercatat" },
];

interface KonteksLogin {
  tahun_ajaran: { id: number; nama: string; is_active: boolean }[];
  semester: string[];
}

interface LoginResponse {
  token: string;
  user: SessionUser;
  roles: string[];
  konteks: Konteks;
}

/**
 * Halaman login meniru mockup (pola RDM): panel branding kiri + form kanan.
 * Terhubung ke API: dropdown Tahun Ajaran dari GET /konteks-login,
 * masuk lewat POST /auth/login (Sanctum) dengan konteks yang dipilih.
 */
export default function LoginPage() {
  const router = useRouter();
  const [lihatPassword, setLihatPassword] = useState(false);
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [taId, setTaId] = useState<number | "">("");
  const [semester, setSemester] = useState<"ganjil" | "genap">("ganjil");
  const [daftarTa, setDaftarTa] = useState<KonteksLogin["tahun_ajaran"]>([]);
  const [gagal, setGagal] = useState<string | null>(null);
  const [sibuk, setSibuk] = useState(false);

  useEffect(() => {
    if (getSession()) {
      router.replace(berandaPeran(getSession()!.roles));
      return;
    }
    api
      .publik<KonteksLogin>("GET", "/konteks-login")
      .then((k) => {
        setDaftarTa(k.tahun_ajaran);
        const aktif = k.tahun_ajaran.find((t) => t.is_active) ?? k.tahun_ajaran[0];
        if (aktif) setTaId(aktif.id);
      })
      .catch(() => setGagal("Tidak dapat menghubungi server. Periksa apakah backend sedang berjalan."));
  }, [router]);

  async function masuk(e: React.FormEvent) {
    e.preventDefault();
    if (taId === "") return;
    setSibuk(true);
    setGagal(null);
    try {
      const hasil = await api.publik<LoginResponse>("POST", "/auth/login", {
        username,
        password,
        tahun_ajaran_id: taId,
        semester,
      });
      const sesi: Session = {
        token: hasil.token,
        user: hasil.user,
        roles: hasil.roles,
        konteks: hasil.konteks,
      };
      setSession(sesi);
      router.replace(berandaPeran(hasil.roles));
    } catch (err) {
      setGagal(err instanceof Error ? err.message : "Login gagal.");
    } finally {
      setSibuk(false);
    }
  }

  return (
    <div className="flex min-h-screen bg-gradient-to-br from-indigo-100 via-[#eef0fa] to-white">
      <div className="hidden w-1/2 flex-col justify-center bg-gradient-to-br from-indigo-600 via-violet-600 to-violet-800 px-12 text-white lg:flex">
        <p className="text-sm font-semibold uppercase tracking-widest text-indigo-200">
          SMK IT AL-ABROR
        </p>
        <h1 className="mt-3 text-4xl font-bold leading-tight">
          Sistem Rapor Digital SMK yang Modern
        </h1>
        <p className="mt-3 max-w-md text-indigo-100">
          Satu sistem untuk admin, guru, dan wali kelas — dari pengisian nilai
          sampai rapor siap cetak.
        </p>
        <ul className="mt-10 space-y-4">
          {FITUR.map((f) => (
            <li key={f.judul} className="flex gap-3">
              <span className="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/15 text-sm">
                ✓
              </span>
              <span>
                <span className="block font-semibold">{f.judul}</span>
                <span className="text-sm text-indigo-100">{f.isi}</span>
              </span>
            </li>
          ))}
        </ul>
      </div>

      <div className="flex flex-1 items-center justify-center px-5 py-10">
        <form className="w-full max-w-md rounded-[1.75rem] bg-white p-8 shadow-xl shadow-indigo-900/5 ring-1 ring-slate-900/5" onSubmit={masuk}>
          <h2 className="text-2xl font-bold text-slate-900">Masuk</h2>
          <p className="mt-1 text-sm text-slate-500">
            Rapor Digital SMK — SMK IT AL-ABROR
          </p>

          <label className="mt-6 block text-sm font-medium text-slate-700">
            Username / NUPTK
            <input
              required
              autoComplete="username"
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
              placeholder="Masukkan username atau NUPTK"
            />
          </label>

          <label className="mt-4 block text-sm font-medium text-slate-700">
            Password
            <span className="relative mt-1 block">
              <input
                required
                type={lihatPassword ? "text" : "password"}
                autoComplete="current-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full rounded-xl border border-slate-200 px-3 py-2.5 pr-20 text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                placeholder="Masukkan password"
              />
              <button
                type="button"
                onClick={() => setLihatPassword((v) => !v)}
                className="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50"
              >
                {lihatPassword ? "Sembunyikan" : "Lihat"}
              </button>
            </span>
          </label>

          <div className="mt-4 grid grid-cols-2 gap-3">
            <label className="block text-sm font-medium text-slate-700">
              Tahun Ajaran
              <select
                required
                value={taId}
                onChange={(e) => setTaId(Number(e.target.value))}
                className="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-900 outline-none transition focus:border-indigo-500"
              >
                {daftarTa.length === 0 && <option value="">Memuat…</option>}
                {daftarTa.map((t) => (
                  <option key={t.id} value={t.id}>
                    {t.nama}
                  </option>
                ))}
              </select>
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Semester
              <select
                value={semester}
                onChange={(e) => setSemester(e.target.value as "ganjil" | "genap")}
                className="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-900 outline-none transition focus:border-indigo-500"
              >
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
              </select>
            </label>
          </div>

          <button
            type="submit"
            disabled={sibuk || taId === ""}
            className="mt-6 w-full rounded-xl bg-indigo-600 px-4 py-3 font-semibold text-white shadow-sm shadow-indigo-600/30 transition hover:bg-indigo-700 disabled:opacity-50"
          >
            {sibuk ? "Memeriksa…" : "Login"}
          </button>

          {gagal && (
            <p className="mt-4 rounded-xl bg-red-50 px-3 py-2.5 text-sm text-red-700 ring-1 ring-inset ring-red-600/10">{gagal}</p>
          )}

          <p className="mt-4 text-center text-sm text-slate-500">
            Lupa password? Guru menghubungi admin untuk reset password.
          </p>
        </form>
      </div>
    </div>
  );
}
