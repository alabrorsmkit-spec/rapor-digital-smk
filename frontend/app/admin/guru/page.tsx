"use client";

import { useState } from "react";
import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { useAksi, useLoad } from "@/lib/useLoad";
import { btnBahaya, btnKecil, Field, inputCls, Modal, PesanBox, SeksiForm } from "@/components/ui";

interface BarisAmpu {
  id?: number;
  mapel_id: string;
  kelas_id: string;
  semester: string;
}

export default function GuruAdminPage() {
  const [resetUntuk, setResetUntuk] = useState<Baris | null>(null);
  const [passwordBaru, setPasswordBaru] = useState("");
  const aksi = useAksi();

  // --- Pengampu langsung dari form guru (seperti CBT) ---
  const [barisAmpu, setBarisAmpu] = useState<BarisAmpu[]>([]);
  const [ampuAwal, setAmpuAwal] = useState<BarisAmpu[]>([]);
  const [galatAmpu, setGalatAmpu] = useState<string | null>(null);

  const { data: referensi } = useLoad(async () => {
    const [mapel, kelas] = await Promise.all([
      api.get<Baris[]>("/admin/mapel?per_page=100"),
      api.get<Baris[]>("/admin/kelas?per_page=100"),
    ]);
    return { mapel, kelas };
  });

  async function muatAmpu(row: Baris | null) {
    setGalatAmpu(null);
    if (!row) {
      setBarisAmpu([]);
      setAmpuAwal([]);
      return;
    }
    try {
      const data = await api.get<Baris[]>(`/admin/guru-mapel-kelas?guru_id=${row.id}&per_page=100`);
      const baris: BarisAmpu[] = data.map((r) => ({
        id: Number(r.id),
        mapel_id: String(r.mapel_id),
        kelas_id: String(r.kelas_id),
        semester: String(r.semester),
      }));
      setBarisAmpu(baris);
      setAmpuAwal(baris);
    } catch {
      setBarisAmpu([]);
      setAmpuAwal([]);
    }
  }

  /** Samakan pengampu tersimpan dengan isi editor: hapus yang dicabut, buat yang baru. */
  async function sinkronAmpu(guruId: number): Promise<boolean> {
    const kunci = (b: BarisAmpu) => `${b.mapel_id}|${b.kelas_id}|${b.semester}`;
    const baris = barisAmpu.map((b) => ({ ...b }));
    const gagal: string[] = [];

    const idTersisa = new Set(baris.filter((b) => b.id).map((b) => b.id));
    for (const lama of ampuAwal) {
      if (lama.id && !idTersisa.has(lama.id)) {
        try {
          await api.del(`/admin/guru-mapel-kelas/${lama.id}`);
        } catch (e) {
          gagal.push(e instanceof Error ? e.message : "Gagal menghapus pengampu lama.");
        }
      }
    }

    const sudahAda = new Set(ampuAwal.map(kunci));
    const unik = new Set<string>();
    for (const b of baris) {
      if (b.id || !b.mapel_id || !b.kelas_id) continue;
      const k = kunci(b);
      if (sudahAda.has(k) || unik.has(k)) continue;
      unik.add(k);
      try {
        const dibuat = await api.post<Baris>("/admin/guru-mapel-kelas", {
          guru_id: guruId,
          mapel_id: Number(b.mapel_id),
          kelas_id: Number(b.kelas_id),
          semester: b.semester,
        });
        b.id = Number(dibuat.id);
      } catch (e) {
        gagal.push(e instanceof Error ? e.message : "Gagal menambah pengampu.");
      }
    }

    setBarisAmpu(baris);
    setAmpuAwal(baris.filter((b) => b.id));
    if (gagal.length) {
      setGalatAmpu(gagal[0]);
      return false;
    }
    setGalatAmpu(null);
    return true;
  }

  function ubahBaris(i: number, ubah: Partial<BarisAmpu>) {
    setBarisAmpu((lama) => lama.map((b, j) => (j === i ? { ...b, ...ubah } : b)));
  }

  const seksiAmpu = (
    <div className="mt-6">
      <SeksiForm judul="Mapel yang Diampu" />
      <p className="mt-1.5 text-xs text-slate-500">
        Tentukan mata pelajaran dan kelas yang diampu guru ini langsung dari form ini — pengampu tersimpan
        bersama data guru, tanpa perlu membuka menu Pengampu.
      </p>
      {galatAmpu && (
        <p className="mt-3 rounded-xl bg-red-50 px-3 py-2.5 text-sm text-red-800">
          Data guru tersimpan, tetapi pengampu belum lengkap: {galatAmpu} Perbaiki lalu klik Simpan lagi.
        </p>
      )}
      <div className="mt-3 space-y-2">
        {barisAmpu.map((b, i) => (
          <div
            key={i}
            className="grid grid-cols-1 gap-2 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-900/5 sm:grid-cols-2"
          >
            <Field label="Mata Pelajaran">
              <select
                value={b.mapel_id}
                onChange={(e) => ubahBaris(i, { mapel_id: e.target.value })}
                className={inputCls}
              >
                <option value="">— pilih —</option>
                {(referensi?.mapel ?? []).map((m) => (
                  <option key={String(m.id)} value={String(m.id)}>
                    {String(m.nama)}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Kelas">
              <select
                value={b.kelas_id}
                onChange={(e) => ubahBaris(i, { kelas_id: e.target.value })}
                className={inputCls}
              >
                <option value="">— pilih —</option>
                {(referensi?.kelas ?? []).map((k) => (
                  <option key={String(k.id)} value={String(k.id)}>
                    {String(k.nama)}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Semester">
              <select
                value={b.semester}
                onChange={(e) => ubahBaris(i, { semester: e.target.value })}
                className={inputCls}
              >
                <option value="ganjil">Ganjil</option>
                <option value="genap">Genap</option>
              </select>
            </Field>
            <div className="flex items-end pb-0.5">
              <button
                type="button"
                className={btnBahaya}
                onClick={() => setBarisAmpu((lama) => lama.filter((_, j) => j !== i))}
              >
                Hapus
              </button>
            </div>
          </div>
        ))}
        {barisAmpu.length === 0 && (
          <p className="rounded-xl bg-slate-50 px-3 py-2.5 text-sm text-slate-500 ring-1 ring-slate-900/5">
            Belum ada mapel yang diampu. Klik “+ Tambah Mapel” untuk menambahkan.
          </p>
        )}
      </div>
      <button
        type="button"
        className={`${btnKecil} mt-3`}
        onClick={() => setBarisAmpu((lama) => [...lama, { mapel_id: "", kelas_id: "", semester: "ganjil" }])}
      >
        + Tambah Mapel
      </button>
    </div>
  );

  async function simpanReset(reload: () => void) {
    if (!resetUntuk) return;
    const hasil = await aksi.jalankan(
      () => api.post(`/admin/guru/${resetUntuk.id}/reset-password`, { password: passwordBaru }),
      "Password berhasil direset. Token lama guru dicabut."
    );
    if (hasil !== null) {
      setResetUntuk(null);
      setPasswordBaru("");
      reload();
    }
  }

  return (
    <>
      <CrudPage
        endpoint="/admin/guru"
        judulForm="Guru"
        kolom={[
          { key: "nama", label: "Nama" },
          { key: "nik", label: "NIK" },
          {
            key: "jenis_kelamin",
            label: "JK",
            render: (r: Baris) => (r.jenis_kelamin === "L" ? "Laki-laki" : "Perempuan"),
          },
          {
            key: "user",
            label: "Username Login",
            render: (r: Baris) => {
              const u = r.user as { username?: string } | null;
              return u?.username ?? "—";
            },
          },
        ]}
        fields={[
          { key: "nama", label: "Nama Guru", required: true, grup: "Identitas Guru" },
          { key: "nik", label: "NIK (jadi username & password awal)", required: true, grup: "Identitas Guru" },
          { key: "nip", label: "NIP (opsional)", grup: "Identitas Guru" },
          {
            grup: "Identitas Guru",
            key: "jenis_kelamin",
            label: "Jenis Kelamin",
            tipe: "select",
            required: true,
            options: [
              { value: "L", label: "Laki-laki" },
              { value: "P", label: "Perempuan" },
            ],
          },
          { key: "tempat_lahir", label: "Tempat Lahir", grup: "Data Pribadi" },
          { key: "tanggal_lahir", label: "Tanggal Lahir", tipe: "date", grup: "Data Pribadi" },
          { key: "pendidikan_terakhir", label: "Pendidikan Terakhir", grup: "Data Pribadi" },
        ]}
        aksiBaris={(row, reload) => (
          <button className={btnKecil} onClick={() => setResetUntuk(row)}>
            Reset Password
          </button>
        )}
        toolbar={() => null}
        onBukaForm={(row) => void muatAmpu(row)}
        renderSeksiTambahan={() => seksiAmpu}
        setelahSimpan={sinkronAmpu}
      />
      {resetUntuk && (
        <Modal judul={`Reset Password — ${String(resetUntuk.nama)}`} onTutup={() => setResetUntuk(null)}>
          <div className="space-y-3">
            <Field label="Password baru (min. 6 karakter)">
              <input
                type="text"
                value={passwordBaru}
                onChange={(e) => setPasswordBaru(e.target.value)}
                className={inputCls}
                placeholder="Ketik password baru"
              />
            </Field>
            <PesanBox pesan={aksi.pesan} />
            <div className="flex justify-end gap-2">
              <button onClick={() => setResetUntuk(null)} className={btnKecil}>
                Batal
              </button>
              <button
                disabled={aksi.sibuk || passwordBaru.length < 6}
                onClick={() => void simpanReset(() => window.location.reload())}
                className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
              >
                {aksi.sibuk ? "Menyimpan…" : "Reset Password"}
              </button>
            </div>
          </div>
        </Modal>
      )}
    </>
  );
}
