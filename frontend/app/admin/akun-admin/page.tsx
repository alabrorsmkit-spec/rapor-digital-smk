"use client";

import { useState } from "react";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnBahaya, btnBiru, btnKecil, btnNetral, btnPrimer, Chip, ErrorBox, Field, inputCls, Loading, Modal, PesanBox } from "@/components/ui";

interface AkunAdmin {
  id: number;
  name: string;
  username: string;
  email: string | null;
  is_active: boolean;
  is_self: boolean;
  dibuat_pada: string | null;
}

interface FormAkun {
  id: number | null;
  name: string;
  username: string;
  email: string;
  password: string;
  is_active: boolean;
}

const formKosong: FormAkun = { id: null, name: "", username: "", email: "", password: "", is_active: true };

export default function AkunAdminPage() {
  const { data, error, loading, reload } = useLoad<AkunAdmin[]>(() => api.get("/admin/akun-admin"));
  const [form, setForm] = useState<FormAkun | null>(null);
  const [resetUntuk, setResetUntuk] = useState<AkunAdmin | null>(null);
  const [passwordBaru, setPasswordBaru] = useState("");
  const aksi = useAksi();

  async function simpan() {
    if (!form) return;
    const hasil = form.id
      ? await aksi.jalankan(
          () =>
            api.put(`/admin/akun-admin/${form.id}`, {
              name: form.name,
              username: form.username,
              email: form.email || null,
              is_active: form.is_active,
            }),
          "Akun admin diperbarui."
        )
      : await aksi.jalankan(
          () =>
            api.post("/admin/akun-admin", {
              name: form.name,
              username: form.username,
              email: form.email || null,
              password: form.password,
            }),
          "Akun admin baru dibuat."
        );
    if (hasil !== null) {
      setForm(null);
      void reload();
    }
  }

  async function hapus(akun: AkunAdmin) {
    if (!window.confirm(`Hapus akun admin ${akun.name} (${akun.username})? Akun ini tidak bisa login lagi.`)) return;
    const hasil = await aksi.jalankan(() => api.del(`/admin/akun-admin/${akun.id}`), "Akun admin dihapus.");
    if (hasil !== null) void reload();
  }

  async function resetPassword() {
    if (!resetUntuk) return;
    const hasil = await aksi.jalankan(
      () => api.post(`/admin/akun-admin/${resetUntuk.id}/reset-password`, { password: passwordBaru }),
      `Password ${resetUntuk.username} berhasil direset.`
    );
    if (hasil !== null) {
      setResetUntuk(null);
      setPasswordBaru("");
    }
  }

  if (loading) return <Loading />;
  if (error || !data) return <ErrorBox pesan={error ?? "Gagal memuat"} cobaLagi={() => void reload()} />;

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center gap-2">
        <p className="text-sm text-slate-600">
          Akun dengan peran admin — bisa masuk panel admin penuh. Akun yang sedang dipakai dan admin terakhir tidak bisa dihapus.
        </p>
        <button className={`${btnBiru} ml-auto`} onClick={() => setForm({ ...formKosong })}>
          + Tambah Admin
        </button>
      </div>
      <PesanBox pesan={aksi.pesan} />
      <div className="overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-slate-200 text-left text-slate-500">
              <th className="px-4 py-3 font-medium">Nama</th>
              <th className="px-4 py-3 font-medium">Username</th>
              <th className="px-4 py-3 font-medium">Email</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {data.map((a) => (
              <tr key={a.id} className="border-b border-slate-100 last:border-0">
                <td className="px-4 py-2.5 font-medium">
                  {a.name}
                  {a.is_self && <span className="ml-2 text-xs font-normal text-slate-400">(akun Anda)</span>}
                </td>
                <td className="px-4 py-2.5">{a.username}</td>
                <td className="px-4 py-2.5">{a.email ?? "-"}</td>
                <td className="px-4 py-2.5">
                  <Chip teks={a.is_active ? "Aktif" : "Nonaktif"} warna={a.is_active ? "hijau" : "merah"} />
                </td>
                <td className="px-4 py-2.5">
                  <div className="flex flex-wrap gap-1.5">
                    <button
                      className={btnKecil}
                      onClick={() =>
                        setForm({
                          id: a.id,
                          name: a.name,
                          username: a.username,
                          email: a.email ?? "",
                          password: "",
                          is_active: a.is_active,
                        })
                      }
                    >
                      Edit
                    </button>
                    <button className={btnKecil} onClick={() => { setResetUntuk(a); setPasswordBaru(""); }}>
                      Reset Password
                    </button>
                    {!a.is_self && (
                      <button className={btnBahaya} onClick={() => void hapus(a)}>
                        Hapus
                      </button>
                    )}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {form && (
        <Modal judul={form.id ? "Edit Akun Admin" : "Tambah Akun Admin"} onTutup={() => setForm(null)} lebar="max-w-lg">
          <div className="space-y-3">
            <Field label="Nama">
              <input className={inputCls} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </Field>
            <Field label="Username (untuk login)">
              <input className={inputCls} value={form.username} onChange={(e) => setForm({ ...form, username: e.target.value })} />
            </Field>
            <Field label="Email (opsional)">
              <input className={inputCls} type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </Field>
            {!form.id && (
              <Field label="Password awal (minimal 6 karakter)">
                <input className={inputCls} type="text" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
              </Field>
            )}
            {form.id && (
              <label className="flex items-center gap-2 text-sm">
                <input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} />
                Akun aktif (bisa login)
              </label>
            )}
            <PesanBox pesan={aksi.pesan} />
            <div className="flex justify-end gap-2">
              <button className={btnNetral} onClick={() => setForm(null)}>
                Batal
              </button>
              <button className={btnPrimer} disabled={aksi.sibuk} onClick={() => void simpan()}>
                {aksi.sibuk ? "Menyimpan…" : "Simpan"}
              </button>
            </div>
          </div>
        </Modal>
      )}

      {resetUntuk && (
        <Modal judul={`Reset Password — ${resetUntuk.name}`} onTutup={() => setResetUntuk(null)} lebar="max-w-md">
          <div className="space-y-3">
            <p className="text-sm text-slate-600">
              Semua sesi login {resetUntuk.username} akan dicabut. Sampaikan password baru ini langsung ke orangnya.
            </p>
            <Field label="Password baru (minimal 6 karakter)">
              <input className={inputCls} type="text" value={passwordBaru} onChange={(e) => setPasswordBaru(e.target.value)} />
            </Field>
            <PesanBox pesan={aksi.pesan} />
            <div className="flex justify-end gap-2">
              <button className={btnNetral} onClick={() => setResetUntuk(null)}>
                Batal
              </button>
              <button className={btnPrimer} disabled={aksi.sibuk} onClick={() => void resetPassword()}>
                {aksi.sibuk ? "Mereset…" : "Reset Password"}
              </button>
            </div>
          </div>
        </Modal>
      )}
    </div>
  );
}
