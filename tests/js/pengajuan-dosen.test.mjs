import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

function komponen(path, mocks) {
    const view = readFileSync(new URL('../../resources/views/dosen/' + path + '.blade.php', import.meta.url), 'utf8');
    const script = view.split('<script>')[1].split('</script>')[0].replaceAll('@js(csrf_token())', "'csrf'");
    let buat;
    runInNewContext(script, {
        document: { addEventListener: (_, callback) => callback() },
        Alpine: { data: (_, factory) => { buat = factory; } },
        ...mocks,
    });
    return buat;
}

const sukses = data => ({ ok: true, json: async () => ({ status: 'success', data }) });

test('Daftar membedakan gagal memuat dan hasil kosong setelah mencoba lagi', async () => {
    const responses = [{ ok: false, status: 503 }, sukses({}), sukses([])];
    const daftar = komponen('pengajuan/dosen', { fetch: async () => responses.shift() })();
    for (let i = 0; i < 2; i++) {
        await daftar.fetchData();
        assert.ok(daftar.galatMuat);
        assert.equal(daftar.loading, false);
    }
    await daftar.fetchData();
    assert.equal(daftar.galatMuat, '');
    assert.equal(daftar.daftar.length, 0);
});

test('Detail gagal tidak menampilkan status palsu atau mengirim pengajuan', async () => {
    const responses = [{ ok: false, status: 404 }, sukses({}), sukses({ status_terkini: null, riwayat_tahapan: [] })];
    const detail = komponen('pengajuan/show', { fetch: async () => responses.shift() })('Dosen', 1, true);
    for (let i = 0; i < 2; i++) {
        await detail.ambilTimeline();
        assert.equal(detail.statusSekarang, null);
        assert.ok(detail.galatMuat);
        detail.kirimPengajuan();
        assert.equal(detail.submitting, false);
    }
    await detail.ambilTimeline();
    assert.equal(detail.galatMuat, '');
    assert.equal(detail.statusSekarang, 'Draft');
});

test('Riwayat mengikuti peran peninjau dan tidak menebak pelaku lama', async () => {
    const data = { status_terkini: 'diterima', riwayat_tahapan: [
        { status: 'diajukan' },
        { status: 'direvisi', peran_peninjau: null },
        { status: 'direview', peran_peninjau: 'Admin' },
        { status: 'diterima', peran_peninjau: 'Kaprodi' },
    ] };
    const detail = komponen('pengajuan/show', { fetch: async () => sukses(data) })('Dosen', 1, true);
    await detail.ambilTimeline();
    assert.deepEqual(Array.from(detail.riwayat, r => r.oleh), ['Dosen', null, 'Admin', 'Kaprodi']);
});

test('Tanggal pengajuan pertama tetap sama setelah revisi dan persetujuan', async () => {
    const kegiatan = {
        created_at: '2026-11-01T01:00:00Z',
        timeline: [
            { status: 'diajukan', tanggal_status: '2026-11-01T18:00:00Z' },
            { status: 'direvisi', tanggal_status: '2026-11-03T01:00:00Z' },
            { status: 'diajukan', tanggal_status: '2026-11-04T01:00:00Z' },
        ],
        status_terkini: { status: 'diterima', tanggal_status: '2026-11-05T01:00:00Z' },
    };
    const daftar = komponen('pengajuan/dosen', { fetch: async () => sukses([
        kegiatan, { ...kegiatan, timeline: [] }, { created_at: kegiatan.created_at },
    ]) })();
    await daftar.fetchData();
    assert.equal(daftar.daftar[0].tanggal, '2 November 2026');
    assert.equal(daftar.daftar[1].tanggal, '');
    assert.equal(daftar.daftar[2].tanggal, '1 November 2026');
});

test('Daftar berita dapat dicoba lagi dan mengabaikan kegagalan filter lama', async () => {
    let tolak;
    const tertunda = new Promise((_, reject) => { tolak = reject; });
    const berhasil = { success: true, data: [{ id: 42 }], meta: { total: 1, last_page: 1 } };
    const responses = [{ success: false }, tertunda, berhasil];
    const berita = komponen('berita/index', {
        URLSearchParams, apiBerita: async () => responses.shift(), beritaUntukTampilan: row => row,
    })();
    await berita.muatData();
    assert.ok(berita.galatMuat);
    assert.equal(berita.loading, false);
    const lama = berita.muatData();
    berita.aktif = 'Draft';
    await berita.muatData();
    tolak(new Error('503'));
    await lama;
    assert.equal(berita.galatMuat, '');
    assert.equal(berita.daftar[0].id, 42);
    assert.equal(berita.total, 1);
});

test('Tab Draft hanya menampilkan kegiatan yang belum diajukan dan tetap bisa dicari', async () => {
    const daftar = komponen('pengajuan/dosen', { fetch: async () => sukses([
        { nama_kegiatan: 'Riset', status_terkini: null },
        { nama_kegiatan: 'Riset lain', status_terkini: { status: 'diajukan' } },
        { nama_kegiatan: 'Seminar', status_terkini: null },
    ]) })();
    await daftar.fetchData();
    assert.ok(daftar.tab.includes('Draft'));
    daftar.aktif = 'Draft';
    assert.equal(daftar.jumlah('Draft'), 2);
    daftar.cari = 'riset';
    assert.deepEqual(Array.from(daftar.tampil, item => item.judul), ['Riset']);
});
