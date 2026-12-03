"use client";

import { useState } from "react";
import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { useAksi } from "@/lib/useLoad";
import { btnKecil, Field, inputCls, Modal, PesanBox } from "@/components/ui";

export default function GuruAdminPage() {
  const [resetUntuk, setResetUntuk] = useState<Baris | null>(null);
  const [passwordBaru, setPasswordBaru] = useState("");
  const aksi = useAksi();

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
