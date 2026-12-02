# Panduan Deploy — Oracle Cloud Always Free

Menjalankan Rapor Digital SMK di server gratis Oracle Cloud, memakai domain
sekolah sendiri:

- Aplikasi: **https://rapor.smkitalabror.we.id**
- API: **https://api.smkitalabror.we.id**
- Domain dikelola di **IDWebHost** (DNS diarahkan ke IP server Oracle)
- Biaya: Rp 0, selama akun tetap **Always Free** (jangan upgrade)

Gambaran langkahnya: 1) daftar Oracle, 2) buat server, 3) buka port,
4) pasang Docker dan ambil kode, 5) atur DNS di IDWebHost, 6) jalankan.

---

## Langkah 1 — Daftar Oracle Cloud Free Tier

1. Buka **oracle.com/cloud/free** → **Start for free**.
2. Isi nama, email, dan negara (Indonesia).
3. **Home region: pilih `Singapore (Singapore)`** — region terdekat dengan
   Indonesia. ⚠️ Home region **tidak bisa diganti** setelah pendaftaran,
   jadi pastikan benar sebelum lanjut.
4. Verifikasi dengan **kartu debit/kredit**. Kartu hanya untuk verifikasi
   identitas; pada akun Always Free kartu **tidak dapat ditagih** selama
   Anda tidak menekan tombol *Upgrade* ke Pay As You Go. **Jangan upgrade.**
5. Tunggu email aktivasi akun (beberapa menit sampai 1 hari), lalu masuk ke
   Oracle Cloud Console.

## Langkah 2 — Buat server (instance)

1. Menu ☰ → **Compute** → **Instances** → **Create instance**.
2. Name: `rapor-smk`.
3. Image: **Canonical Ubuntu 24.04** (bawaan, tidak perlu diganti).
4. Shape: klik **Change shape** → pilih **Ampere** (ARM) →
   **VM.Standard.A1.Flex** → atur **2 OCPU** dan **12 GB RAM**.
   ⚠️ Banyak panduan lama menyebut 4 OCPU / 24 GB — jatah gratis sejak
   Juni 2026 adalah **2 OCPU / 12 GB**. Melebihi jatah membuat instance
   dinonaktifkan Oracle.
5. Networking: biarkan VCN bawaan, pastikan **Assign a public IPv4 address**
   terpilih. Catat **Public IP address** yang didapat — dipakai di Langkah 6.
6. SSH keys: pilih **Generate a key pair for me** → klik
   **Save private key** dan simpan berkasnya baik-baik (berkas ini kunci
   masuk server; **tidak bisa diunduh ulang**).
7. Klik **Create**.
8. Bila muncul **"Out of host capacity"**: kapasitas ARM gratis memang
   sering penuh. Tunggu dan coba lagi di jam lain (mis. pagi hari). Bila
   berhari-hari gagal, kabari — kita pindah ke rencana cadangan (Railway).

## Langkah 3 — Buka port 80 dan 443

Di halaman instance:

1. Klik nama **Virtual cloud network** → **Subnets** → klik subnet →
   **Security Lists** → **Default Security List**.
2. **Add Ingress Rules**, buat dua aturan:
   - Source CIDR `0.0.0.0/0`, IP Protocol **TCP**, Destination Port Range **80**
   - Source CIDR `0.0.0.0/0`, IP Protocol **TCP**, Destination Port Range **443**
   (Port 22 untuk SSH sudah terbuka secara bawaan.)

## Langkah 4 — Masuk server dan pasang Docker

Dari Terminal (Linux/Mac), PowerShell/Windows Terminal, atau Termux:

```bash
ssh -i <berkas-private-key> ubuntu@<IP-PUBLIK-SERVER>
```

Lalu di dalam server:

```bash
# Pasang Docker (otomatis aktif setiap server menyala)
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker ubuntu
exit
```

Masuk lagi dengan perintah ssh yang sama, lalu buka firewall bawaan image
Ubuntu Oracle (langkah ini yang paling sering terlewat):

```bash
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
sudo netfilter-persistent save
```

## Langkah 5 — Ambil kode dan siapkan pengaturan produksi

```bash
git clone https://github.com/alabrorsmkit-spec/rapor-digital-smk.git
cd rapor-digital-smk

# Kata sandi database (samakan isinya, jangan pakai contoh)
printf 'DB_PASSWORD=GantiDenganPasswordKuat123\n' > .env

# Pengaturan backend
cp backend/.env.example backend/.env
nano backend/.env
```

Di dalam `backend/.env`, ubah baris berikut (sisanya biarkan):

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.smkitalabror.we.id
FRONTEND_URL=https://rapor.smkitalabror.we.id
ADMIN_PASSWORD=GantiDenganPasswordAdminKuat
```

Simpan (Ctrl+O, Enter, Ctrl+X), lalu buat kunci aplikasi:

```bash
docker compose -f docker-compose.prod.yml run --rm backend php artisan key:generate
```

## Langkah 6 — Arahkan domain di IDWebHost

1. Login **Member Area IDWebHost** → menu **Domain** → pilih
   **smkitalabror.we.id** → **DNS Management**.
   (Nameserver domain harus bawaan IDWebHost: `ns1.idwebhost.id` dan
   `ns2.idwebhost.id`.)
2. **Add New Record**, buat dua record tipe **A**:
   - Host Name `rapor` → Address: **IP publik server Oracle**
   - Host Name `api` → Address: **IP publik server Oracle** (yang sama)
3. **Save Changes**. Propagasi DNS butuh beberapa menit sampai beberapa jam.

## Langkah 7 — Jalankan aplikasi

```bash
cd ~/rapor-digital-smk
docker compose -f docker-compose.prod.yml up -d --build
```

Build pertama butuh ±5–15 menit. Setelah selesai, isi data awal (akun admin
dan tahun ajaran) — **sekali saja**:

```bash
docker compose -f docker-compose.prod.yml exec backend php artisan db:seed --force
```

Cek semua layanan menyala:

```bash
docker compose -f docker-compose.prod.yml ps
```

## Langkah 8 — Uji

Buka **https://rapor.smkitalabror.we.id** → halaman login harus tampil dengan
HTTPS (gembok). Masuk sebagai admin: username `admin`, kata sandi =
`ADMIN_PASSWORD` yang Anda tulis di Langkah 5. Segera uji juga menu Profil →
ganti kata sandi.

---

## Perawatan

- **Memperbarui aplikasi** setelah ada perubahan di GitHub:
  ```bash
  cd ~/rapor-digital-smk
  git pull
  docker compose -f docker-compose.prod.yml up -d --build
  ```
- **Backup database** (biasakan, terutama **sebelum libur panjang**):
  ```bash
  export COMPOSE_FILE=docker-compose.prod.yml
  ./scripts/backup-db.sh
  ```
  Salin berkas hasil backup ke tempat lain (unduh ke komputer Anda).
- Server dan semua layanan menyala otomatis setelah VM restart
  (`restart: unless-stopped` + Docker aktif saat boot).

## Risiko yang perlu diketahui

Oracle dapat mengambil kembali instance Always Free yang dianggap
**menganggur total selama 7 hari** (pemakaian CPU, jaringan, dan memori
semuanya di bawah 20%). Aplikasi yang dipakai guru setiap hari sekolah
umumnya aman; titik rawannya adalah libur panjang tanpa akses sama sekali.
Karena itu backup sebelum libur itu penting: bila instance sampai diambil,
tinggal buat instance baru, ulangi panduan ini, lalu pulihkan backup
(`./scripts/restore-db.sh`).

## Pemecahan masalah

| Gejala | Periksa |
|---|---|
| Situs tidak bisa dibuka sama sekali | Propagasi DNS belum selesai; cek `rapor.smkitalabror.we.id` di dnschecker.org sudah mengarah ke IP server |
| DNS sudah benar tapi tetap tidak terbuka | Port 80/443 di Security List (Langkah 3) dan iptables (Langkah 4); lalu `docker compose -f docker-compose.prod.yml ps` — semua harus `Up` |
| HTTPS/gembok gagal | Caddy belum dapat sertifikat karena DNS belum mengarah saat Caddy mulai; tunggu DNS benar lalu `docker compose -f docker-compose.prod.yml restart caddy` |
| Halaman tampil tapi login gagal terus | API belum sehat: `docker compose -f docker-compose.prod.yml logs backend` |
| "Out of host capacity" berhari-hari | Berhenti mencoba; pindah ke Railway (rencana cadangan yang sudah dibandingkan) |
