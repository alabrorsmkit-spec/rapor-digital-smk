"use client";

import { useState, type ReactNode } from "react";
import { api, ApiError } from "@/lib/api";
import { useLoad, useAksi } from "@/lib/useLoad";
import { btnBahaya, btnKecil, btnNetral, btnPrimer, ErrorBox, Field, inputCls, Loading, Modal, PesanBox, SeksiForm } from "./ui";

export interface Kolom {
  key: string;
  label: string;
  render?: (row: Baris) => ReactNode;
}

export interface FieldDef {
  key: string;
  label: string;
  tipe?: "text" | "number" | "select" | "date";
  options?: { value: string; label: string }[];
  required?: boolean;
  hint?: string;
  /** Nama seksi (Form A): field pertama pada grup baru memunculkan judul seksi. */
  grup?: string;
  /** Rentang dua kolom penuh pada grid form. */
  penuh?: boolean;
}

export type Baris = Record<string, unknown>;

interface DaftarResp {
  data: Baris[];
}

/**
 * Halaman CRUD generik untuk data master admin (Bab 8.2):
 * daftar berpaginasi + cari, tambah/edit lewat modal, hapus dengan konfirmasi.
 */
export default function CrudPage({
  endpoint,
  kolom,
  fields,
  judulForm = "Data",
  bisaCari = true,
  aksiBaris,
  toolbar,
  perPage = 100,
  onBukaForm,
  renderSeksiTambahan,
  setelahSimpan,
}: {
  endpoint: string;
  kolom: Kolom[];
  fields: FieldDef[];
  judulForm?: string;
  bisaCari?: boolean;
  aksiBaris?: (row: Baris, reload: () => void) => ReactNode;
  toolbar?: (reload: () => void) => ReactNode;
  perPage?: number;
  /** Dipanggil setiap form dibuka: row = data yang diubah, null = tambah baru. */
  onBukaForm?: (row: Baris | null) => void;
  /** Seksi tambahan di dalam form, di bawah grid field (mis. editor relasi). */
  renderSeksiTambahan?: (form: Baris) => ReactNode;
  /** Dijalankan setelah simpan utama berhasil; false = form tetap terbuka. */
  setelahSimpan?: (id: number) => Promise<boolean>;
}) {
  const [cari, setCari] = useState("");
  const [kata, setKata] = useState("");
  const [form, setForm] = useState<Baris | null>(null); // null = tertutup; {} = tambah
  const [nilai, setNilai] = useState<Record<string, string>>({});
  const aksi = useAksi();

  const { data, error, loading, reload } = useLoad<DaftarResp>(async () => {
    const q = new URLSearchParams({ per_page: String(perPage) });
    if (kata) q.set("search", kata);
    const hasil = await api.getMeta<Baris[]>(`${endpoint}?${q.toString()}`);
    return { data: hasil.data };
  }, [endpoint, kata, perPage]);

  function bukaTambah() {
    setNilai({});
    setForm({});
    onBukaForm?.(null);
  }

  function bukaEdit(row: Baris) {
    const awal: Record<string, string> = {};
    for (const f of fields) {
      const v = row[f.key];
      awal[f.key] = v === null || v === undefined ? "" : String(v);
    }
    setNilai(awal);
    setForm(row);
    onBukaForm?.(row);
  }

  async function simpan(e: React.FormEvent) {
    e.preventDefault();
    const payload: Record<string, unknown> = {};
    for (const f of fields) {
      const mentah = nilai[f.key] ?? "";
      if (mentah === "" && !f.required) continue;
      payload[f.key] = f.tipe === "number" ? Number(mentah) : mentah;
    }
    const id = form && typeof form.id === "number" ? form.id : null;
    const hasil = await aksi.jalankan(
      () => (id ? api.put(`${endpoint}/${id}`, payload) : api.post(endpoint, payload)),
      id ? "Perubahan disimpan." : "Data ditambahkan."
    );
    if (hasil !== null) {
      if (setelahSimpan) {
        const idHasil = id ?? (typeof (hasil as Baris).id === "number" ? ((hasil as Baris).id as number) : null);
        if (idHasil !== null) {
          const ok = await setelahSimpan(idHasil);
          if (!ok) {
            // Data utama tersimpan, tetapi seksi tambahan gagal: form tetap
            // terbuka agar admin dapat membaca pesan galatnya dan mengulang.
            void reload();
            return;
          }
        }
      }
      setForm(null);
      void reload();
    }
  }

  async function hapus(row: Baris) {
    if (!window.confirm("Hapus data ini? Tindakan ini tidak dapat dibatalkan dari halaman ini.")) return;
    const hasil = await aksi.jalankan(() => api.del(`${endpoint}/${row.id}`), "Data dihapus.");
    if (hasil !== null) void reload();
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        {bisaCari && (
          <form
            className="flex gap-2"
            onSubmit={(e) => {
              e.preventDefault();
              setKata(cari);
            }}
          >
            <input
              value={cari}
              onChange={(e) => setCari(e.target.value)}
              placeholder="Cari…"
              className="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500"
            />
            <button type="submit" className={btnNetral}>
              Cari
            </button>
          </form>
        )}
        <div className="ml-auto flex gap-2">
          {toolbar?.(() => void reload())}
          <button onClick={bukaTambah} className={btnPrimer}>
            + Tambah {judulForm}
          </button>
        </div>
      </div>

      <PesanBox pesan={aksi.pesan} />

      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorBox pesan={error} cobaLagi={() => void reload()} />
      ) : (
        <div className="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-900/5">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-200 text-left text-slate-500">
                {kolom.map((k) => (
                  <th key={k.key} className="px-4 py-3 font-medium">
                    {k.label}
                  </th>
                ))}
                <th className="px-4 py-3 font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {(data?.data ?? []).map((row) => (
                <tr key={String(row.id)} className="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                  {kolom.map((k) => (
                    <td key={k.key} className="px-4 py-2.5">
                      {k.render ? k.render(row) : String(row[k.key] ?? "—")}
                    </td>
                  ))}
                  <td className="whitespace-nowrap px-4 py-2.5">
                    <div className="flex flex-wrap gap-1.5">
                      {aksiBaris?.(row, () => void reload())}
                      <button onClick={() => bukaEdit(row)} className={btnKecil}>
                        Ubah
                      </button>
                      <button onClick={() => void hapus(row)} className={btnBahaya}>
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
              {(data?.data ?? []).length === 0 && (
                <tr>
                  <td colSpan={kolom.length + 1} className="px-4 py-6 text-center text-slate-500">
                    Belum ada data.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      )}

      {form !== null && (
        <Modal judul={`${form.id ? "Ubah" : "Tambah"} ${judulForm}`} onTutup={() => setForm(null)} lebar="max-w-2xl">
          <form onSubmit={simpan}>
            {aksi.pesan && (
              <div className="mb-4">
                <PesanBox pesan={aksi.pesan} />
              </div>
            )}
            <div className="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
              {(() => {
                const simpul: ReactNode[] = [];
                let grupAktif: string | undefined;
                for (const f of fields) {
                  if (f.grup && f.grup !== grupAktif) {
                    grupAktif = f.grup;
                    simpul.push(
                      <div key={`grup-${f.grup}`} className="sm:col-span-2">
                        <SeksiForm judul={f.grup} />
                      </div>
                    );
                  }
                  simpul.push(
                    <div key={f.key} className={f.penuh ? "sm:col-span-2" : undefined}>
                      <Field label={f.label} required={f.required}>
                        {f.tipe === "select" ? (
                          <select
                            required={f.required}
                            value={nilai[f.key] ?? ""}
                            onChange={(e) => setNilai((n) => ({ ...n, [f.key]: e.target.value }))}
                            className={inputCls}
                          >
                            <option value="">— pilih —</option>
                            {(f.options ?? []).map((o) => (
                              <option key={o.value} value={o.value}>
                                {o.label}
                              </option>
                            ))}
                          </select>
                        ) : (
                          <input
                            type={f.tipe ?? "text"}
                            required={f.required}
                            value={nilai[f.key] ?? ""}
                            onChange={(e) => setNilai((n) => ({ ...n, [f.key]: e.target.value }))}
                            className={inputCls}
                          />
                        )}
                        {f.hint && <span className="mt-1 block text-xs font-normal text-slate-500">{f.hint}</span>}
                      </Field>
                    </div>
                  );
                }
                return simpul;
              })()}
            </div>
            {renderSeksiTambahan?.(form)}
            <div className="-mx-6 -mb-6 mt-6 flex justify-end gap-2 rounded-b-3xl border-t border-slate-100 bg-slate-50/70 px-6 py-4">
              <button type="button" onClick={() => setForm(null)} className={btnNetral}>
                Batal
              </button>
              <button type="submit" disabled={aksi.sibuk} className={btnPrimer}>
                {aksi.sibuk ? "Menyimpan…" : "Simpan"}
              </button>
            </div>
          </form>
        </Modal>
      )}
    </div>
  );
}

export function pesanDariError(e: unknown): string {
  if (e instanceof ApiError) return e.message;
  if (e instanceof Error) return e.message;
  return "Terjadi kesalahan";
}
