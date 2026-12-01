"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { api, berandaPeran, getSession } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnNetral, btnPrimer, ErrorBox, Field, inputCls, Loading, PesanBox } from "@/components/ui";

interface Profil {
  id: number;
  username: string;
  name: string | null;
  email: string | null;
  roles: string[];
  foto_url: string | null;
  guru: {
    id: number;
    nama: string;
    nuptk: string;
    nip: string | null;
    tempat_lahir: string | null;
    tanggal_lahir: string | null;
    pendidikan_terakhir: string | null;
    jenis_kelamin: string;
  } | null;
}

export default function ProfilPage() {
  const router = useRouter();
  const [sesi] = useState(() => getSession());
  const { data, error, loading, reload } = useLoad<Profil>(() => api.get("/profil"));
  const aksi = useAksi();
  const berkasRef = useRef<HTMLInputElement>(null);

  const [form, setForm] = useState<Record<string, string>>({});
  const [pwLama, setPwLama] = useState("");
  const [pwBaru, setPwBaru] = useState("");
  const [pwUlang, setPwUlang] = useState("");
  const aksiPw = useAksi();

  useEffect(() => {
    if (!sesi) router.replace("/login");
  }, [sesi, router]);

  useEffect(() => {
    if (data) {
      setForm({
        nama: data.guru?.nama ?? data.name ?? "",
        email: data.email ?? "",
        nip: data.guru?.nip ?? "",
        tempat_lahir: data.guru?.tempat_lahir ?? "",
        tanggal_lahir: data.guru?.tanggal_lahir ?? "",
        pendidikan_terakhir: data.guru?.pendidikan_terakhir ?? "",
        jenis_kelamin: data.guru?.jenis_kelamin ?? "L",
      });
    }
  }, [data]);

  if (!sesi) return <Loading teks="Memeriksa sesi…" />;
  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat profil"} cobaLagi={() => void reload()} />;

  const set = (k: string) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) =>
    setForm((f) => ({ ...f, [k]: e.target.value }));

  async function simpanProfil(e: React.FormEvent) {
    e.preventDefault();
    const payload: Record<string, unknown> = { email: form.email || null };
    if (data!.guru) {
      payload.nama = form.nama;
      payload.nip = form.nip || null;
      payload.tempat_lahir = form.tempat_lahir || null;
      payload.tanggal_lahir = form.tanggal_lahir || null;
      payload.pendidikan_terakhir = form.pendidikan_terakhir || null;
      payload.jenis_kelamin = form.jenis_kelamin;
    } else {
      payload.name = form.nama;
    }
    const hasil = await aksi.jalankan(() => api.put("/profil", payload), "Profil disimpan.");
    if (hasil !== null) void reload();
  }

  async function unggahFoto(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;
    const formData = new FormData();
    formData.append("foto", file);
    const hasil = await aksi.jalankan(() => api.upload("/profil/foto", formData), "Foto profil diperbarui.");
    if (hasil !== null) void reload();
    e.target.value = "";
  }

  async function gantiPassword(e: React.FormEvent) {
    e.preventDefault();
    if (pwBaru !== pwUlang) {
      aksiPw.setPesan({ jenis: "gagal", teks: "Konfirmasi password baru tidak sama." });
      return;
    }
    const hasil = await aksiPw.jalankan(
      () => api.put("/auth/password", { password_lama: pwLama, password_baru: pwBaru }),
      "Password berhasil diganti. Perangkat lain yang login dengan akun ini telah dikeluarkan."
    );
    if (hasil !== null) {
      setPwLama("");
      setPwBaru("");
      setPwUlang("");
    }
  }

  return (
    <div className="min-h-screen bg-slate-100 text-slate-900">
      <header className="flex items-center justify-between bg-emerald-900 px-5 py-3 text-emerald-50">
        <p className="font-bold">Profil Saya</p>
        <Link href={berandaPeran(sesi.roles)} className="text-sm text-emerald-100 hover:underline">
          ← Kembali ke Beranda
        </Link>
      </header>

      <main className="mx-auto max-w-3xl space-y-4 p-5">
        <div className="flex flex-wrap items-center gap-4 rounded-2xl bg-white p-5 shadow-sm">
          {data.foto_url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={data.foto_url} alt="Foto profil" className="h-20 w-20 rounded-full object-cover" />
          ) : (
            <div className="flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-2xl font-bold text-emerald-800">
              {(data.guru?.nama ?? data.username).slice(0, 1)}
            </div>
          )}
          <div>
            <p className="text-lg font-semibold">{data.guru?.nama ?? data.name ?? data.username}</p>
            <p className="text-sm text-slate-500">
              Username: {data.username}
              {data.guru && <> — NUPTK: {data.guru.nuptk}</>}
            </p>
            <input ref={berkasRef} type="file" accept="image/*" className="hidden" onChange={unggahFoto} />
            <button onClick={() => berkasRef.current?.click()} disabled={aksi.sibuk} className={`${btnNetral} mt-2`}>
              Ganti Foto
            </button>
          </div>
        </div>

        <form onSubmit={simpanProfil} className="space-y-3 rounded-2xl bg-white p-5 shadow-sm">
          <h2 className="font-semibold">Data Profil</h2>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label="Nama">
              <input value={form.nama ?? ""} onChange={set("nama")} className={inputCls} required />
            </Field>
            <Field label="Email">
              <input type="email" value={form.email ?? ""} onChange={set("email")} className={inputCls} />
            </Field>
            {data.guru && (
              <>
                <Field label="NIP">
                  <input value={form.nip ?? ""} onChange={set("nip")} className={inputCls} />
                </Field>
                <Field label="Jenis Kelamin">
                  <select value={form.jenis_kelamin ?? "L"} onChange={set("jenis_kelamin")} className={inputCls}>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                  </select>
                </Field>
                <Field label="Tempat Lahir">
                  <input value={form.tempat_lahir ?? ""} onChange={set("tempat_lahir")} className={inputCls} />
                </Field>
                <Field label="Tanggal Lahir">
                  <input type="date" value={form.tanggal_lahir ?? ""} onChange={set("tanggal_lahir")} className={inputCls} />
                </Field>
                <Field label="Pendidikan Terakhir">
                  <input value={form.pendidikan_terakhir ?? ""} onChange={set("pendidikan_terakhir")} className={inputCls} />
                </Field>
              </>
            )}
          </div>
          <PesanBox pesan={aksi.pesan} />
          <button type="submit" disabled={aksi.sibuk} className={btnPrimer}>
            {aksi.sibuk ? "Menyimpan…" : "Simpan Profil"}
          </button>
        </form>

        <form onSubmit={gantiPassword} className="space-y-3 rounded-2xl bg-white p-5 shadow-sm">
          <h2 className="font-semibold">Ganti Password</h2>
          <div className="grid gap-3 sm:grid-cols-3">
            <Field label="Password Lama">
              <input type="password" value={pwLama} onChange={(e) => setPwLama(e.target.value)} className={inputCls} required />
            </Field>
            <Field label="Password Baru (min. 6)">
              <input type="password" value={pwBaru} onChange={(e) => setPwBaru(e.target.value)} className={inputCls} required minLength={6} />
            </Field>
            <Field label="Ulangi Password Baru">
              <input type="password" value={pwUlang} onChange={(e) => setPwUlang(e.target.value)} className={inputCls} required />
            </Field>
          </div>
          <PesanBox pesan={aksiPw.pesan} />
          <button type="submit" disabled={aksiPw.sibuk} className={btnPrimer}>
            {aksiPw.sibuk ? "Memproses…" : "Ganti Password"}
          </button>
        </form>
      </main>
    </div>
  );
}
