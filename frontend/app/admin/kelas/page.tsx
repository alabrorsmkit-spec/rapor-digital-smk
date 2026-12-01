"use client";

import { useState } from "react";
import CrudPage, { type Baris } from "@/components/CrudPage";
import { api } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnKecil, btnNetral, btnPrimer, ErrorBox, Field, inputCls, Loading, Modal, PesanBox } from "@/components/ui";

interface Opsi {
  value: string;
  label: string;
}

export default function KelasAdminPage() {
  const [waliUntuk, setWaliUntuk] = useState<Baris | null>(null);
  const [anggotaUntuk, setAnggotaUntuk] = useState<Baris | null>(null);

  const { data: referensi } = useLoad(async () => {
    const [ta, jurusan, guru] = await Promise.all([
      api.get<Baris[]>("/admin/tahun-ajaran?per_page=100"),
      api.get<Baris[]>("/admin/jurusan?per_page=100"),
      api.get<Baris[]>("/admin/guru?per_page=100"),
    ]);
    return { ta, jurusan, guru };
  });

  const opsiTa: Opsi[] = (referensi?.ta ?? []).map((t) => ({ value: String(t.id), label: String(t.nama) }));
  const opsiJurusan: Opsi[] = (referensi?.jurusan ?? []).map((j) => ({
    value: String(j.id),
    label: `${String(j.kode)} — ${String(j.nama)}`,
  }));
  const opsiGuru: Opsi[] = (referensi?.guru ?? []).map((g) => ({ value: String(g.id), label: String(g.nama) }));

  return (
    <>
      <CrudPage
        endpoint="/admin/kelas"
        judulForm="Kelas"
        kolom={[
          { key: "nama", label: "Kelas" },
          {
            key: "jurusan",
            label: "Jurusan",
            render: (r: Baris) => {
              const j = r.jurusan as { nama?: string } | null;
              return j?.nama ?? "—";
            },
          },
          {
            key: "wali_kelas",
            label: "Wali Kelas",
            render: (r: Baris) => {
              const w = (r.wali_kelas ?? r.waliKelas) as { nama?: string } | null;
              return w?.nama ?? <span className="text-amber-700">Belum ditetapkan</span>;
            },
          },
          { key: "kurikulum", label: "Kurikulum" },
        ]}
        fields={[
          { key: "tahun_ajaran_id", label: "Tahun Ajaran", tipe: "select", required: true, options: opsiTa },
          { key: "jurusan_id", label: "Jurusan", tipe: "select", required: true, options: opsiJurusan },
          {
            key: "tingkat",
            label: "Tingkat",
            tipe: "select",
            required: true,
            options: [
              { value: "10", label: "X (10)" },
              { value: "11", label: "XI (11)" },
              { value: "12", label: "XII (12)" },
            ],
          },
          { key: "nomor_rombel", label: "Nomor Rombel", tipe: "number", required: true },
          { key: "kurikulum", label: "Kurikulum", hint: "Kosongkan untuk bawaan: Kurikulum Merdeka" },
        ]}
        aksiBaris={(row) => (
          <>
            <button className={btnKecil} onClick={() => setWaliUntuk(row)}>
              Wali Kelas
            </button>
            <button className={btnKecil} onClick={() => setAnggotaUntuk(row)}>
              Anggota
            </button>
          </>
        )}
      />

      {waliUntuk && (
        <ModalWali
          kelas={waliUntuk}
          opsiGuru={opsiGuru}
          onTutup={() => setWaliUntuk(null)}
        />
      )}
      {anggotaUntuk && <ModalAnggota kelas={anggotaUntuk} onTutup={() => setAnggotaUntuk(null)} />}
    </>
  );
}

function ModalWali({
  kelas,
  opsiGuru,
  onTutup,
}: {
  kelas: Baris;
  opsiGuru: Opsi[];
  onTutup: () => void;
}) {
  const [guruId, setGuruId] = useState("");
  const aksi = useAksi();

  async function simpan() {
    const hasil = await aksi.jalankan(
      () => api.put(`/admin/kelas/${kelas.id}/wali-kelas`, { guru_id: Number(guruId) }),
      "Wali kelas ditetapkan. Akun guru tersebut otomatis mendapat peran Wali Kelas."
    );
    if (hasil !== null) setTimeout(onTutup, 600);
  }

  return (
    <Modal judul={`Wali Kelas — ${String(kelas.nama)}`} onTutup={onTutup}>
      <div className="space-y-3">
        <Field label="Guru yang menjadi wali kelas">
          <select value={guruId} onChange={(e) => setGuruId(e.target.value)} className={inputCls}>
            <option value="">— pilih guru —</option>
            {opsiGuru.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </select>
        </Field>
        <PesanBox pesan={aksi.pesan} />
        <div className="flex justify-end gap-2">
          <button onClick={onTutup} className={btnNetral}>
            Tutup
          </button>
          <button onClick={() => void simpan()} disabled={!guruId || aksi.sibuk} className={btnPrimer}>
            Tetapkan
          </button>
        </div>
      </div>
    </Modal>
  );
}

function ModalAnggota({ kelas, onTutup }: { kelas: Baris; onTutup: () => void }) {
  const [siswaBaru, setSiswaBaru] = useState("");
  const aksi = useAksi();

  const { data, error, loading, reload } = useLoad(async () => {
    const [anggota, semua] = await Promise.all([
      api.getMeta<Baris[]>(`/admin/kelas/${kelas.id}/siswa?per_page=200`),
      api.get<Baris[]>("/admin/siswa?per_page=200"),
    ]);
    const idAnggota = new Set(anggota.data.map((a) => Number((a.siswa as Baris | undefined)?.id ?? a.siswa_id)));
    return {
      anggota: anggota.data,
      calon: semua.filter((s) => !idAnggota.has(Number(s.id))),
    };
  }, [kelas.id]);

  async function tambah() {
    const hasil = await aksi.jalankan(
      () => api.post(`/admin/kelas/${kelas.id}/siswa`, { siswa_id: Number(siswaBaru) }),
      "Siswa ditambahkan ke kelas."
    );
    if (hasil !== null) {
      setSiswaBaru("");
      void reload();
    }
  }

  async function keluarkan(siswaId: number) {
    const hasil = await aksi.jalankan(
      () => api.del(`/admin/kelas/${kelas.id}/siswa/${siswaId}`),
      "Siswa dikeluarkan dari kelas."
    );
    if (hasil !== null) void reload();
  }

  return (
    <Modal judul={`Anggota Kelas — ${String(kelas.nama)}`} onTutup={onTutup} lebar="max-w-2xl">
      <div className="space-y-3">
        <div className="flex gap-2">
          <select value={siswaBaru} onChange={(e) => setSiswaBaru(e.target.value)} className={inputCls}>
            <option value="">— pilih siswa untuk ditambahkan —</option>
            {(data?.calon ?? []).map((s) => (
              <option key={String(s.id)} value={String(s.id)}>
                {String(s.nama)} (NISN {String(s.nisn)})
              </option>
            ))}
          </select>
          <button onClick={() => void tambah()} disabled={!siswaBaru || aksi.sibuk} className={btnPrimer}>
            Tambah
          </button>
        </div>
        <PesanBox pesan={aksi.pesan} />
        {loading ? (
          <Loading />
        ) : error ? (
          <ErrorBox pesan={error} />
        ) : (
          <div className="max-h-80 overflow-y-auto rounded-lg border border-slate-200">
            <table className="w-full text-sm">
              <tbody>
                {(data?.anggota ?? []).map((a) => {
                  const s = (a.siswa ?? a) as Baris;
                  return (
                    <tr key={String(s.id)} className="border-b border-slate-100 last:border-0">
                      <td className="px-3 py-2">{String(s.nama)}</td>
                      <td className="px-3 py-2 text-slate-500">{String(s.nisn ?? "")}</td>
                      <td className="px-3 py-2 text-right">
                        <button onClick={() => void keluarkan(Number(s.id))} className={btnKecil}>
                          Keluarkan
                        </button>
                      </td>
                    </tr>
                  );
                })}
                {(data?.anggota ?? []).length === 0 && (
                  <tr>
                    <td className="px-3 py-4 text-center text-slate-500">Belum ada anggota.</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        )}
        <div className="flex justify-end">
          <button onClick={onTutup} className={btnNetral}>
            Tutup
          </button>
        </div>
      </div>
    </Modal>
  );
}
