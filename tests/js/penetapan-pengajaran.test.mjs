import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const view = readFileSync(new URL('../../resources/views/admin-kaprodi/penetapan-pengajaran.blade.php', import.meta.url), 'utf8');
const script = view.slice(view.indexOf('function penetapanPengajaranApp'), view.lastIndexOf('</script>'));

function halaman() {
    const create = runInNewContext(script + '\npenetapanPengajaranApp', { URLSearchParams });
    const app = create({ initial: { angkatan: 2025, id_tahun_akademik: 8 }, baseUrl: '' });
    app.sinkronUrl = () => {};
    return app;
}

test('gagal memuat angkatan baru membersihkan seluruh data lama', async () => {
    const app = halaman();
    app.paketList = [{ id: 1, angkatan: 2025 }];
    app.selectedPaketId = '1';
    app.pengampuList = [{ id: 2 }];
    app.selectedPenugasanId = '2';
    app.penggantiList = [{ id: 3 }];
    app.filter.angkatan = '2024';
    app.requestJson = async url => {
        if (url.startsWith('/opsi')) return { data: { periode: [{ id_tahun_akademik: 8 }], angkatan: [2024, 2025] } };
        throw { status: 503, message: 'Gagal memuat paket' };
    };
    await app.ubahFilterKonteks();
    assert.equal(app.notifikasi.galat, 'Gagal memuat paket');
    assert.equal(app.paketList.length + app.pengampuList.length + app.penggantiList.length, 0);
    assert.equal(app.selectedPaketId + app.selectedPenugasanId, '');
});

test('respons kelas sebelumnya tidak menimpa pengganti kelas terpilih', async () => {
    const app = halaman();
    let selesai;
    app.requestJson = url => url.includes('/10/')
        ? new Promise(resolve => { selesai = resolve; })
        : Promise.resolve({ data: [{ id_penugasan: 20 }] });
    const lama = app.pilihPenugasanUntukPengganti(10);
    await app.pilihPenugasanUntukPengganti(20);
    selesai({ data: [{ id_penugasan: 10 }] });
    await lama;
    assert.equal(app.selectedPenugasanId, '20');
    assert.equal(app.penggantiList[0].id_penugasan, 20);
    assert.equal(app.loading.pengganti, false);
});

test('galat permintaan pengampu lama tidak membatalkan paket baru', async () => {
    const app = halaman();
    let gagal;
    app.requestJson = url => url.endsWith('=1')
        ? new Promise((resolve, reject) => { gagal = reject; })
        : Promise.resolve({ data: [] });
    const lama = app.bukaPengampuUntukPaket(1);
    await app.bukaPengampuUntukPaket(2);
    gagal({ status: 404, message: 'Paket lama' });
    await lama;
    assert.equal(app.selectedPaketId, '2');
    assert.equal(app.notifikasi.galat, '');
});
