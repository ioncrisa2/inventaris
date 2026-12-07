# Design System & Navigasi — Standar Proyek

Berlaku untuk **halaman/komponen baru** dan **revisi yang diminta** ke depannya.
Halaman lama yang belum mengikuti ini TIDAK perlu diretrofit otomatis — cukup
disesuaikan saat memang sedang direvisi/disentuh untuk alasan lain.

Tujuan: hindari "AI slop" / tampilan generik — keterbacaan data dan hierarki
visual yang bersih di atas dekorasi.

## 1. Aturan UI/UX

**Card untuk stat widget & tabel data.** Card (border/shadow) dipakai untuk
stat widget (angka metrik utama, mis. `<x-stat-card>`) dan tabel data
(`<x-data-table>` — sudah membungkus dengan card secara otomatis, jangan
bungkus manual dengan `<div class="card">` tambahan di luar komponen). Area
filter **tidak** dibungkus card — biarkan menyatu dengan background halaman
supaya tidak terasa sempit/terkotak-kotak.
- `<x-filter-card>` (card pembungkus filter) **jangan dipakai lagi** di
  halaman baru — ganti dengan panel filter collapsible (lihat poin 4).

**Tabel bersih di dalam card.** Di dalam `<x-data-table>`, tetap pakai
pembatas horizontal tipis antar baris (bukan garis tebal/berulang, bukan
card per-baris). Header tabel:
- **Sticky** saat halaman di-scroll (`position: sticky; top: <tinggi topbar>`
  pada `<thead>` atau `<th>`).
- Background abu-abu sangat muda (mis. `bg-body-tertiary` / variabel custom
  `--table-header-bg` kalau belum ada, buat baru) supaya baris header tegas
  beda dari baris data — bukan cuma bold text tanpa warna latar seperti
  kebanyakan tabel lama di app ini.

**Rekap + Rincian → Tab, bukan tumpuk vertikal.** Kalau satu halaman punya
tabel "Rekapitulasi" (ringkasan per kategori) dan tabel "Rincian" (baris
detail), JANGAN taruh keduanya atas-bawah di satu scroll panjang (pola lama
di `laporan/inventaris.blade.php` dkk.). Pisah jadi dua tab. Belum ada
komponen tab reusable di app ini — kalau ini halaman pertama yang butuh,
buat `resources/views/components/tabs.blade.php` (Bootstrap nav-tabs biasa,
bukan library baru) lalu reuse untuk halaman berikutnya.

**Filter yang bisa diciutkan (collapsible).** Panel filter laporan (tanggal,
unit kerja, golongan, dst.) default bisa di-collapse. Saat filter aktif
diterapkan, tampilkan cuma ringkasan teks parameter aktif (mis. "Juli 2026 ·
Unit IT · Golongan Kel. 1") di posisi header filter, bukan form penuh
terbuka terus — supaya ruang baca tabel maksimal. Belum ada komponen ini;
kalau membuat, taruh di `resources/views/components/filter-panel.blade.php`
(collapsible pakai Bootstrap `collapse`, bukan `<x-filter-card>` yang lama).

## 2. Struktur Menu Sidebar (Domain-Driven)

Sumber kebenaran navigasi: `app/Support/NavigationMenu.php` (dipakai bareng
sidebar & topbar). JANGAN kumpulkan semua "Laporan" jadi satu grup terpisah
— gabungkan laporan ke grup domain kerjanya masing-masing. Struktur saat ini
(per revisi ini) — kalau menambah menu baru, masukkan ke grup domain yang
paling sesuai, jangan bikin grup "Laporan" baru:

- **Menu Utama**: Dashboard
- **SDM & Kehadiran** (`sdm-kehadiran`): Unit Kerja, Karyawan, Absensi, Hari
  Libur, Laporan Kepegawaian, Laporan Absensi
- **Penggajian** (`penggajian`): Komponen Gaji, Transaksi Gaji, Laporan
  Penggajian
- **Manajemen Aset** (`manajemen-aset`): Inventaris Barang, Penyusutan Aset
  (route `laporan.penyusutan`, label sidebar "Penyusutan Aset" bukan
  "Laporan Penyusutan"), Laporan Inventaris
- **Administrasi** (`administrasi`): Manajemen Pengguna, Role & Hak Akses,
  Pengaturan Aplikasi

**Menu System Owner** (`NavigationMenu::ownerGroups()`, semua label bahasa
Indonesia) dikelompokkan menurut jenis pekerjaan owner, bukan per modul:

- **Ringkasan Platform** (link) — panel "Perlu tindakan" di atas
- **Request Produk** (link) — badge jumlah request baru
- **Koperasi & Pengguna** (`koperasi-pengguna`): Daftar Koperasi (baca
  saja), Analitik Koperasi, Daftar Pengguna, Role & Hak Akses
- **Operasional Platform** (`operasional-platform`): Akses Fitur,
  Pengumuman, Maintenance, Backup & Restore — halaman yang MENGUBAH platform
- **Pemantauan Sistem** (`pemantauan-sistem`): Kesehatan Sistem,
  Penyimpanan, Log Aktivitas — halaman yang hanya MEMBACA kondisi

Menu owner baru: kontrol yang mengubah platform → Operasional Platform;
yang hanya memantau → Pemantauan Sistem. Badge menu diisi lewat
`App\Support\OwnerNavigationBadges` (di-cache 60 detik; panggil `forget()`
setelah aksi yang mengubah isinya) — jangan menghitung ulang query berat di
setiap render sidebar. Owner tidak mengubah data koperasi; perubahan masa
aktif/override tetap lewat Super Admin di Manajemen Koperasi.

Penamaan label sidebar: kalau item itu sendirian atau utama di domainnya,
boleh singkat tanpa prefiks "Laporan" (mis. "Penyusutan Aset"). Kalau
berdampingan dengan data master domain yang sama (mis. Karyawan + Laporan
Kepegawaian), boleh tetap pakai prefiks "Laporan X" supaya jelas beda dari
halaman data masternya.

## 3. Token Desain (diadaptasi dari taste-skill)

Sumber kebenaran: blok `:root` + `[data-bs-theme="dark"]` di awal
`resources/css/custom.css`. Pakai token, jangan tulis nilai mentah baru.

- **Font**: Geist (teks) + Geist Mono (kode barang/NIK, kelas `.table-code`).
  Jangan kembali ke Inter/Roboto/Plus Jakarta Sans dkk.
- **Ukuran huruf**: hanya `--fs-xs` 13px (label, header tabel, badge, meta),
  `--fs-sm` 14px (isi tabel, nav, tombol), `--fs-base` 16px (paragraf, input),
  `--fs-lg` 20px (judul section), `--fs-xl` 28px (judul halaman, angka stat).
  Tidak ada teks < 13px.
- **Bobot**: 400 dan 500 saja (600 khusus nama brand). Penekanan lewat kontras
  warna, bukan tebal. `fw-bold`/`fw-semibold` sudah dipetakan ke 500.
- **Label**: kalimat biasa — tidak ada `text-transform: uppercase` / huruf
  kapital berspasi lebar.
- **Warna**: netral hangat + SATU aksen teal (`--bs-primary`) untuk tombol
  primary, link, focus ring, nav aktif, baris terpilih. Warna status hanya
  lewat `--app-status-{success,warning,danger,info,neutral}` (+ `-text`, `-bg`,
  `-border`). Tidak ada ungu/lavender, tidak ada gradien dekoratif.
- **Radius**: `--app-radius-sm` 4px, `--app-radius` 6px, `--app-radius-lg`
  8px. Lingkaran hanya untuk avatar.
- **Shadow**: tidak ada saat diam (kartu pakai garis 1px). Shadow hanya untuk
  lapisan melayang (`--app-shadow-overlay`) dan hover kartu yang berupa link.
- **Tombol**: satu gaya isi (`.btn-primary`, maksimal satu per tampilan) dan
  satu gaya sekunder (`.btn-light`/outline sudah diseragamkan).
- **Badge**: satu gaya tint lembut; `bg-*`/`condition-badge--*` otomatis
  dipetakan ke token status.
- **Gerak**: `--app-transition` (150ms, `cubic-bezier(.2,.8,.2,1)`), tanpa
  bounce, tanpa animasi saat scroll; `prefers-reduced-motion` mematikan semua.
- **Spasi**: kelipatan 4 (`--s-1`…`--s-8`).
