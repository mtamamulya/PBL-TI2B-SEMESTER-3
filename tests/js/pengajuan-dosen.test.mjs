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
