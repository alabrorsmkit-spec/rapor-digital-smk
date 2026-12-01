import DashboardShell, { PlaceholderCard } from "@/components/DashboardShell";

export default function WaliKelasPage() {
  return (
    <DashboardShell peran="Wali Kelas" judul="Dashboard Wali Kelas">
      <div className="grid gap-4 md:grid-cols-2">
        <PlaceholderCard
          judul="Pantau Upload Nilai"
          isi="Wali kelas memantau guru/mata pelajaran yang belum upload nilai di kelasnya, lengkap dengan nama siswa yang nilainya masih kosong."
        />
        <PlaceholderCard
          judul="Rekap & Cetak Rapor"
          isi="Rekap nilai semua mata pelajaran per siswa. Cetak Rapor terkunci sampai semua guru sudah upload nilai."
        />
      </div>
    </DashboardShell>
  );
}
