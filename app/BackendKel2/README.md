# BE-7 · Berita, Dashboard, dan Laporan

Implementasi BE-7 dipisah menurut modul frontend:

| Folder | Isi |
|---|---|
| [Berita](Berita/README.md) | Pengajuan, edit, kategori, dan review berita |
| [Dashboard](Dashboard/README.md) | Statistik kategori/semester dan kegiatan selesai |
| [Laporan](Laporan/README.md) | Rekap admin dan ekspor Excel/PDF |

Setiap modul mempunyai `routes.php` sendiri dan dimuat oleh file ini. Endpoint memakai prefix `/api/v1` dan autentikasi Sanctum.

# BE-5: Dokumen dan File

Modul ini mengelola **tautan** dokumen kegiatan. Seluruh endpoint BE-5 berikut memakai autentikasi Sanctum dan prefix `/api/v1`.

## Endpoint

| Method | Path | Fungsi | Siapa yang boleh |
|---|---|---|---|
| GET | `/api/v1/kegiatan/{id}/dokumen` | Mengambil daftar dokumen kegiatan. | Admin/kaprodi dapat melihat; mahasiswa atau dosen pemilik/anggota kegiatan dapat melihat. |
| POST | `/api/v1/kegiatan/{id}/dokumen` | Menyimpan tautan dokumen (`id_jenis_dokumen`, `nama_file`, `tautan`, opsional `id_detail_kegiatan`). | Mahasiswa atau dosen pemilik/anggota kegiatan. |
| GET | `/api/v1/kegiatan/{id}/dokumen/{dokumen}` | Mengambil detail satu dokumen pada kegiatan. | Admin/kaprodi dapat melihat; mahasiswa atau dosen pemilik/anggota kegiatan dapat melihat. |
| GET | `/api/v1/kegiatan/{id}/dokumen-hasil` | Mengambil dokumen berjenis Surat hasil. | Mahasiswa atau dosen pemilik/anggota kegiatan, dan hanya ketika status terakhir kegiatan `selesai`. |
| DELETE | `/api/v1/kegiatan/{id}/dokumen/{dokumen}` | Menghapus dokumen kegiatan. | Mahasiswa atau dosen pemilik/anggota kegiatan, jika seluruh aturan penghapusan terpenuhi. |

`GET /api/v1/jenis-dokumen` disediakan oleh **BackendKel1** untuk mengambil pilihan jenis dokumen.

## Aturan

- Tautan wajib memakai `https` dan host Google Drive/Google Docs, OneDrive, atau SharePoint. Tautan Google Drive berbentuk `/file/d/{id}/view` atau `/edit` dinormalisasi menjadi `/file/d/{id}/preview`.
- Penghapusan hanya diizinkan saat status terakhir kegiatan `diajukan` atau `direvisi`. Penghapusan ditolak untuk Surat hasil, `is_lampiran=true`, serta dokumen yang masih dipakai pada `bukti_history` atau `pengajaran`.
- Dokumen hasil hanya ditampilkan saat status terakhir kegiatan `selesai`; jenis dokumen dicocokkan sebagai `Surat hasil` tanpa peka huruf besar-kecil (serta mengabaikan spasi awal/akhir).

## Service

- `TautanDokumenService::validasi(string $tautan): string` — menerima tautan, mengembalikan tautan tervalidasi atau melempar `ValidationException`.
- `TautanDokumenService::normalisasi(string $tautan): string` — menerima tautan, mengembalikan tautan tervalidasi/ternormalisasi (Drive menjadi `/preview`).
- `TautanDokumenService::buatTautanPreview(string $tautan): string` — menerima tautan, mengembalikan tautan preview ternormalisasi.
- `TautanDokumenService::simpan(Kegiatan $kegiatan, array $data): Dokumen` — menerima kegiatan dan data tautan, mengembalikan dokumen baru dengan `is_lampiran=false`.
- `TautanDokumenService::url(Dokumen $dokumen): ?string` — menerima dokumen, mengembalikan URL yang dapat diakses atau `null`.
- `ImageUploadService::validasi(UploadedFile $file, string $tujuan): string` — menerima gambar dan tujuan `foto-profil`/`sampul-berita`, mengembalikan MIME tervalidasi.
- `ImageUploadService::simpan(UploadedFile $file, string $tujuan): string` — menerima gambar dan tujuan `foto-profil`/`sampul-berita`, mengembalikan path relatif pada disk `public`.
- `ImageUploadService::hapus(?string $path): void` — menerima path gambar, menghapus path yang aman pada disk `public`; service ini ditujukan untuk foto profil dan sampul berita.
- `BuktiHistoryService::catatBukti(Dokumen $dokumen, Timeline|WorkflowTimeline $timeline): BuktiHistory` — menerima dokumen dan timeline kegiatan yang sama, mengembalikan bukti riwayat yang sudah ada atau baru dibuat.
- `JenisDokumenBaku::SURAT_HASIL` — konstanta bernilai `Surat hasil` sebagai jenis dokumen hasil baku.

## Catatan

- `is_lampiran` dimiliki sisi admin (**BackendKel1**); dokumen yang dibuat BE-5 selalu bernilai `false`.
- Upload surat/PDF/QR bukan bagian BE-5.

## Cara test

```bash
php artisan test tests/Feature/BackendKel2
```
