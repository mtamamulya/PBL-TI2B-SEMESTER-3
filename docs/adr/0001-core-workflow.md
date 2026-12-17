# ADR 0001 · Mesin status bersama (Core Workflow)

- Status: **Disetujui** (diselaraskan dengan skema database & implementasi final)
- Pemilik: Lead Backend
- Revisi: 3 (finalisasi 7 keputusan ERD & penyelarasan kode status `revisi` pada berita)

## Konteks

Pengajuan kegiatan dan berita punya status dan aturan perpindahan masing-masing. Blade yang ada membaca
`statusTerkini->status`, menampilkan label seperti "Perlu revisi" dan "Disetujui", dan butuh timeline
(`title`, `at`, `actor`, `note`), flag `editable`, dan hitungan per status.

ERD final sudah menetapkan: tabel `timeline` (id_kegiatan, status, tanggal_status, catatan_revisi) untuk kegiatan,
kolom `berita.status` (publish, draft) + `catatan_revisi` untuk berita, dan enum status kegiatan
(diajukan, direvisi, ditolak, direview, diterima, selesai).

## Keputusan

1. **Satu mesin bersama** (`WorkflowEngine`). Definisi alur ditulis sebagai kode (`KegiatanWorkflow`, `BeritaWorkflow`).
2. **Penyimpanan mengikuti ERD, dipilih per alur** lewat `StatusStore`: `TimelineStore` untuk kegiatan,
   `ColumnStore` untuk berita. Tidak ada tabel riwayat baru (`status_histories` dihapus).
3. **Kegiatan langsung ("Tercatat") tidak membuat baris `timeline`.** Status `tercatat` diturunkan secara dinamis ketika baris `kegiatan` belum memiliki entri `timeline`.
4. **Kode dan label dipisah.** Kode mengikuti skema dan controller aktif (`direvisi`/`diterima` pada kegiatan, `revisi`/`publish` pada berita), sedangkan label mengikuti UI.
5. **Tiga jenis pelaku:** `owner`, `staff` (Gate `review-workflow`), `system`.
6. **Catatan wajib** untuk revisi dan penolakan. `ditolak`, `selesai`, dan `publish` adalah status akhir.
7. **Event `StatusChanged` dikirim setelah commit.** Modul lain bereaksi lewat listener, tidak saling memanggil.
8. **Prestasi tidak memakai alur status.** Pembuatannya dapat merujuk kegiatan berstatus `diterima`/`selesai` atau dicatat secara mandiri.

## Keputusan 7 Perubahan ERD (Butir 3.05)

| # | Area / Tabel | Keputusan Final | Alasan & Implementasi |
|---|---|---|---|
| 1 | `timeline.id_user` | **Disetujui (ditambah, nullable)** | Halaman detail & riwayat membutuhkan nama pelaku perubahan status (`align_timeline_with_erd`). |
| 2 | `berita.status` | **Disetujui (5 nilai: `draft`, `diajukan`, `revisi`, `publish`, `ditolak`)** | Diselaraskan dengan `BeritaController` dan migrasi BE-7 yang memakai kode `revisi` (label UI tetap "Direvisi"). |
| 3 | `tahun_akademik` | **Disetujui (tambah `tanggal_mulai`, `tanggal_selesai` nullable)** | Menentukan periode aktif secara objektif selain flag `status = 1`. |
| 4 | `kegiatan` | **Pertahankan kolom `tanggal_mulai`, `tanggal_selesai`, `lokasi`** | Diperlukan untuk agregasi grafik per semester, rentang tanggal laporan, dan filter cepat tanpa parsing EAV `detail_kegiatan`. |
| 5 | `prestasi` | **Selaraskan ke ERD final + baku ejaan `non-akademik`** | Kolom `id_user`, `created_by`, `id_kegiatan` (nullable), dan detail lomba disimpan langsung di tabel `prestasi`; nilai `jenis_prestasi` dibakukan memakai tanda hubung (`akademik`, `non-akademik`). |
| 6 | Fitur pendukung (Sertifikat, OTP, Login Log) | **Gunakan tabel terpisah / bawaan** | `otp_codes` dan `login_logs` dipisah dari tabel `users`; notifikasi memakai tabel bawaan Laravel `notifications`; verifikasi sertifikat menggunakan kolom/tabel pendukung BE-6 tanpa mengubah struktur inti `prestasi`. |
| 7 | `kurikulum` | **Tambah kolom `total_sks_lulus` (default `144`)** | Menjadi acuan batas kelulusan di ringkasan dashboard mahasiswa tanpa hardcode di kode aplikasi. |

## Konfirmasi Aturan Alur

| Hal | Keputusan |
|---|---|
| Edit dan hapus pengajuan kegiatan | Hanya saat `tercatat`, `diajukan`, dan `direvisi` |
| Hapus berita | Hanya saat `draft` |
| Kegiatan bisa langsung `diterima` tanpa `direview` | Tidak (wajib melalui `direview`) |
| `diterima` menjadi `selesai` | Oleh reviewer/admin setelah dokumen surat hasil terbit |
| Batas jumlah revisi | Tidak dibatasi |
| Nama role reviewer di tabel `role` | `admin`, `dosen` (untuk kategori akademik/pembimbing) |

## Konsekuensi

- (+) Mengikuti ERD yang sudah disepakati, tanpa tabel riwayat ganda; jejak audit kegiatan lengkap.
- (+) Selaras penuh dengan `BeritaController` dan migrasi BE-7 tanpa perlu mengubah kode anggota tim lain.
- (+) Mengubah label tidak perlu migrasi data.
- (−) Berita tidak punya riwayat (hanya status dan catatan terakhir). Cukup untuk UI saat ini; bila nanti dibutuhkan,
  ganti `ColumnStore` dengan `TimelineStore` versi berita tanpa mengubah aturan alur.
- (−) Status terkini kegiatan butuh subquery. Mitigasi: indeks `(id_kegiatan, id_timeline)` dan scope `whereStatus`.

## Alternatif yang ditolak

- Tabel riwayat generik baru (`status_histories`): menduplikasi `timeline` yang sudah ada di ERD.
- Kolom `status` di tabel kegiatan: ERD memakai timeline, dan riwayat tetap harus dibuat terpisah.
- Memaksa kode `'direvisi'` pada tabel `berita`: berisiko memutus kompatibilitas dengan controller dan migrasi tim BE-7 yang sudah berjalan.
- Paket pihak ketiga untuk model state: menambah ketergantungan padahal kebutuhan kita kecil dan spesifik.