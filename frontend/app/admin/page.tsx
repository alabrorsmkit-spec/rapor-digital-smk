import DashboardShell, { PlaceholderCard } from "@/components/DashboardShell";

export default function AdminPage() {
  return (
    <DashboardShell peran="Admin" judul="Dashboard Admin">
      <div className="grid gap-4 md:grid-cols-2">
        <PlaceholderCard
          judul="Data Master"
          isi="Admin mengatur data guru, data siswa, data kelas, mata pelajaran, tahun ajaran/semester, dan menetapkan wali kelas."
        />
        <PlaceholderCard
          judul="Status Pengiriman Nilai"
          isi="Admin memantau guru yang sudah/belum mengirim nilai dan satu-satunya yang dapat membuka kembali nilai terkirim, dengan alasan."
        />
      </div>
    </DashboardShell>
  );
}
