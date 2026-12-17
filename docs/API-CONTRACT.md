# Kontrak API — Kelompok 3 ↔ Kelompok 1

> **Status: DRAFT.** Diisi setelah struktur database final dan kedua tim
> sepakat. Dokumen ini adalah satu-satunya sumber kebenaran soal endpoint;
> kalau ada perubahan di `routes/api.php`, dokumen ini wajib ikut diubah
> di PR yang sama.

---

## Kenapa perlu API

Kelompok 1 dan Kelompok 3 memakai **database yang berbeda**. Artinya:

- Tidak ada `JOIN` lintas tabel antar tim
- Tidak ada foreign key yang menunjuk ke tabel tim lain
- Kalau butuh data tim lain, **panggil API mereka**

Kalau tabel di sisi kita perlu menyimpan referensi ke data Kelompok 1,
simpan **ID-nya saja sebagai kolom biasa** (tanpa constraint FK), misalnya
`id_dosen_eksternal INT UNSIGNED NULL`, lalu ambil detailnya lewat API.

---

## Autentikasi

Memakai **Laravel Sanctum** dengan personal access token.

```
Authorization: Bearer <token>
Accept: application/json
```

Token di-generate sekali oleh masing-masing tim, lalu ditukar secara aman
(jangan kirim lewat chat grup publik, jangan commit ke repo).

Di sisi kita, token Kelompok 1 disimpan di `.env`:

```
KELOMPOK1_API_URL=http://localhost:8001/api/v1
KELOMPOK1_API_TOKEN=xxxxx
```

---

## Format respons standar

Semua endpoint mengembalikan JSON dengan bentuk yang sama.

**Sukses:**

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": { }
}
```

**Sukses dengan paginasi:**

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": [ ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 42,
    "last_page": 3
  }
}
```

**Gagal:**

```json
{
  "success": false,
  "message": "Data tidak ditemukan",
  "errors": { }
}
```

### Kode status yang dipakai

| Kode | Arti                                      |
|------|-------------------------------------------|
| 200  | Berhasil (GET, PUT, PATCH)                |
| 201  | Berhasil dibuat (POST)                    |
| 204  | Berhasil, tanpa isi (DELETE)              |
| 401  | Token tidak ada atau salah                |
| 403  | Token benar tapi tidak berhak             |
| 404  | Data tidak ditemukan                      |
| 422  | Validasi gagal                            |
| 500  | Error di server                           |

---

## Endpoint yang KITA sediakan

> Diisi setelah ERD final.

| Method | Endpoint                      | Keterangan | Status |
|--------|-------------------------------|------------|--------|
| GET    | `/api/v1/ping`                | Cek service hidup | ✅ ada |
| GET    | `/api/v1/integrasi/...`       | _TBD_      | ⬜ |
| POST | `/api/v1/login` | Publik | Autentikasi token Sanctum | ✅ ada |
| GET | `/api/v1/me` | Sanctum | Profil pengguna aktif | ✅ ada |
| POST | `/api/v1/logout` | Sanctum | Hapus token sesi | ✅ ada |
| GET | `/api/v1/mahasiswa/dashboard` | Sanctum (Mahasiswa) | Ringkasan dashboard mahasiswa | ✅ ada |
| GET | `/api/v1/dosen/dashboard/kegiatan` | Sanctum (Dosen/Admin) | Ringkasan kegiatan dosen/admin | ✅ ada |
| GET | `/api/v1/pengajuan-mahasiswa` | Sanctum | Ambil daftar kegiatan & pengajuan user; tambah `?only_pengajuan=1` khusus pengajuan bersurat milik pembuat | ✅ ada |
| POST | `/api/v1/pengajuan-mahasiswa` | Sanctum | Simpan pengajuan atau kegiatan baru dengan payload `id_kategori`, `nama_kegiatan`, `participation`, `member_ids`, `detail`, `detail_files`, `documents` | ✅ ada |
| GET | `/api/v1/pengajuan-mahasiswa/{id}` | Sanctum | Ambil detail lengkap pengajuan beserta `student`, `timeline`, `detail`, `dokumen`, dan `anggota` | ✅ ada |
| POST / PUT | `/api/v1/pengajuan-mahasiswa/{id}` | Sanctum | Update data pengajuan & otomatis ubah status jadi `diajukan` lagi kalau sebelumnya `direvisi` | ✅ ada |
| DELETE | `/api/v1/pengajuan-mahasiswa/{id}` | Sanctum | Hapus pengajuan beserta lampiran file-nya | ✅ ada |
| GET, POST | `/api/v1/kegiatan/{kegiatan}/dokumen` | Sanctum | Daftar & simpan tautan dokumen | ✅ ada |
| GET, DELETE | `/api/v1/kegiatan/{kegiatan}/dokumen/{dokumen}` | Sanctum | Detail & hapus dokumen | ✅ ada |
| GET | `/api/v1/kegiatan/{kegiatan}/dokumen-hasil` | Sanctum | Unduh/ambil surat hasil kegiatan | ✅ ada |
| GET, POST | `/api/v1/mahasiswa/prestasi` | Mahasiswa | Daftar & simpan prestasi | ✅ ada |
| GET | `/api/v1/mahasiswa/katalog-mk` | Sanctum | Katalog mata kuliah (proxy Kel. 1) | ✅ ada |
| GET | `/api/v1/mahasiswa/semester-berjalan` | Sanctum | Mata kuliah semester berjalan | ✅ ada |
| GET | `/api/v1/mahasiswa/riwayat` | Sanctum | Riwayat mata kuliah mahasiswa | ✅ ada |
| GET | `/api/v1/berita/kategori` | Sanctum | Daftar kategori berita | ✅ ada |
| GET | `/api/v1/admin/berita` | Sanctum (Admin) | Antrean moderasi berita | ✅ ada |
| PATCH | `/api/v1/admin/berita/{berita}/review` | Sanctum (Admin) | Review berita (`publish`, `revisi`, `ditolak`) | ✅ ada |
| GET | `/api/v1/admin/laporan` | Sanctum (Admin) | Rekap laporan kegiatan | ✅ ada |
| GET | `/api/v1/admin/laporan/export` | Sanctum (Admin) | Ekspor laporan (`pdf` / `xls`) | ✅ ada |
| POST | `/api/v1/admin/pengajuan/{id}/selesaikan` | Sanctum (Admin) | Menandai pengajuan yang telah disetujui Kaprodi sebagai selesai | ✅ ada |
```

## Endpoint yang KITA panggil (milik Kelompok 1)

> Diisi setelah Kelompok 1 mengirim kontraknya.

| Method | Endpoint | Keterangan | Status |
|--------|----------|------------|--------|
| GET    | _TBD_    | _TBD_      | ⬜ |

---

## Kesepakatan yang perlu diputuskan bersama

Daftar ini dibawa ke rapat koordinasi dua tim:

1. **Siapa pemilik data user/dosen?** Satu tim jadi sumber kebenaran,
   tim lain hanya menyimpan ID-nya. Menyimpan di dua tempat akan membuat
   data tidak sinkron.
2. **Base URL dan port** masing-masing service saat development.
3. **Format tanggal** — disarankan ISO 8601 (`2026-09-29T17:38:00+07:00`).
4. **Bagaimana kalau service tim lain mati?** Perlu fallback atau cache?
5. **Siapa yang menyimpan file dokumen**, dan bagaimana cara tim lain
   mengaksesnya (URL publik, signed URL, atau streaming lewat API)?

---

## Kontrak Data per Halaman (Blade / Web View)

Variabel yang wajib disediakan oleh controller web untuk setiap tampilan Blade. Nilai status menggunakan label dari `statusLabel()`.

| Halaman (Blade) | Pemilik | Variabel Wajib |
|---|---|---|
| Dashboard pengajuan (`dashboard`) | BE-7 | `$user` (`foto_profil`), `$nama`, `$role`, `$labelIdentitas`, `$nomorIdentitas`, `$angkatan`, `$statusAkun`, `$totalPengajuan`, `$totalKegiatan`, `$totalPrestasi`, `$pengajuanRoute`, `$pengajuanTerbaru` (tiap item: key, `nama_kegiatan`, `deskripsi`, `statusTerkini->status`, `created_at`) |
| Dashboard mahasiswa (`dashboard-mhs`) | BE-2 | `$nama`, `$ringkasan` (`tahun_akademik`, `jenis_semester`, `sks_total`, `sks_tempuh`, `semester_ke`, `jumlah_mk`, `sks_semester`, `pengajuan_aktif`, `dokumen_siap`), `$filter` (`q`, `semester`, `tingkat`, `tahun`), `$tahunList`, `$mataKuliah` (paginator; item `mk`, `dosen`, `tingkat`, `semester`, `tahun`) |
| Mata kuliah (`mata-kuliah`) | BE-2 | `$tab` (`berjalan`, `katalog`, `semua`), `$rows` (collection; `mk`, `dosen`, `tingkat`, `periode`, `sks`, `tahun`), `$ringkasan` (`tahun_akademik`, `semester_ke`, `jumlah_berjalan`, `sks_diambil`), `$filter`, `$tahunList` |
| Daftar pengajuan (`pengajuan.index`) | BE-3 | `$all`, `$counts` (kunci = label status), `$rows` (paginator), `$from`, `$to` |
| Form pengajuan/kegiatan (`create`) | BE-3 | `$item` (`id`, `data`: kategori, judul, penyelenggara, tingkat, lokasi, tanggal mulai/selesai, peran, durasi, tautan info, dosen pembimbing, partisipasi, anggota; `documents`: nama, jenis, url), `$advisors`, `$isActivityHistory` |
| Detail pengajuan (`pengajuan.show`) | BE-3 + Lead | `$row` (`id`, `status` label, `title`, `type`, `submitted_at` Carbon, `editable`), `$student` (`name`, `nim`, `prodi`), `$steps` dari `timeline()`, `$files` (`name`, `meta`, `url`) |
| Pengajuan berita (`berita.index`) | BE-7 | `$items` (`id`, `title`, `category`, `submitted_at`, `status`), `$counts` (kunci = label), `$status`, `$query` |
| Detail berita (`berita.show`) | BE-7 | `$item` (`id`, `status`, `title`, `category`, `submitted_at`, `cover`, `source_type`, `previous_activity`, `activity_name`, `content`) |
| Form berita (`form`) | BE-7 | `$item`, `$activities` (`title`), `$categories`. Field kirim: `source_type`, `previous_activity`, `activity_name`, `category`, `title`, `content`, `cover`, `intent` (`draft` atau `submit`) |
| Kegiatan (`kegiatan.index`) | BE-7 | `$allActivities`, `$semesters` |
| Prestasi (`prestasi.index`, `create`) | BE-6 | `$prestasiList` (`id`, `nama`, `bidang`, `bentuk`, `capaian`, `tingkat`, `jenis`, `penyelenggara`, `tanggal`, `tahun`, `kegiatan`, `bukti`), `$kegiatanDiterima` |
| Profil mahasiswa (`mahasiswa.profil`) | BE-1 | `$mahasiswa` (`id_user`, `nama`, `nim`, `angkatan`, `email`, `prodi`, `jenjang`, `status`) |