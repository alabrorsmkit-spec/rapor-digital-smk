import DashboardShell, { PlaceholderCard } from "@/components/DashboardShell";

export default function GuruPage() {
  return (
    <DashboardShell peran="Guru" judul="Beranda Kelas">
      <div className="grid gap-4 md:grid-cols-2">
        <PlaceholderCard
          judul="Penilaian Kurikulum Merdeka"
          isi="Menu di kiri tersusun per mata pelajaran, dengan dropdown kelas di bawahnya. Nilai Sumatif per TP dan nilai SAS menghasilkan Rerata Sumatif, Nilai Rapor, dan Capaian Kompetensi secara otomatis."
        />
        <PlaceholderCard
          judul="Bobot & Kirim Nilai"
          isi="Bobot Sumatif : SAS diatur per mapel-kelas (bawaan 50:50). Tombol Kirim mengunci nilai; pembukaan kembali hanya oleh admin."
        />
      </div>
    </DashboardShell>
  );
}
