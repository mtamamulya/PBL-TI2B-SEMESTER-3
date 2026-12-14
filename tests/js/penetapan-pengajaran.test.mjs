import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const view = readFileSync(new URL('../../resources/views/admin-kaprodi/penetapan-pengajaran.blade.php', import.meta.url), 'utf8');
const script = view.slice(view.indexOf('function penetapanPengajaranApp'), view.lastIndexOf('</script>'));

function halaman() {
    const create = runInNewContext(script + '\npenetapanPengajaranApp', { URLSearchParams, document: { activeElement: null } });
    const app = create({ initial: { angkatan: 2025, id_tahun_akademik: 8 }, baseUrl: '' });
    app.sinkronUrl = () => {};
    app.$nextTick = () => {};
    return app;
}

const pengampu = { id: 32, id_paket: 21, id_enrollment_tingkat_kelas: 9, nama_kelas: 'B', id_dosen: 7, nama_dosen: 'Dosen Uji' };

function formKelasB() {
    const app = halaman();
    app.selectedPaketId = '21';
    app.opsi.kelas = [{ id_enrollment_tingkat_kelas: '9', nama_kelas: 'B' }];
    app.bukaModalTambahPengampu(9);
    app.formPengampu.id_dosen = '7';
    return app;
}

test('simpan langsung menutup dialog, kelas terisi hanya dapat diubah dan tersedia lagi setelah dilepas', async () => {
    const app = formKelasB();
    const metode = [];
    app.requestJson = async (url, opsi) => {
        metode.push(opsi?.method);
        return { data: { ...pengampu, id_dosen: opsi.body.id_dosen } };
    };
    await app.simpanPengampu();
    assert.equal(app.modal.formPengampu, false);
    assert.match(app.notifikasi.sukses, /Dosen Uji/);
    assert.equal(app.kelasTersedia().length, 0);
    app.bukaModalTambahPengampu(9);
    assert.equal(app.modal.formPengampu, false);
    app.opsi.kelas.push({ id_enrollment_tingkat_kelas: 10, nama_kelas: 'C' });
    assert.deepEqual(app.kelasTersedia().map(k => k.nama_kelas), ['C']);
    app.bukaModalEditPengampu(pengampu);
    assert.equal(app.kelasFormPengampu()[0].nama_kelas, 'B');
    app.formPengampu.id_dosen = '8';
    await app.simpanPengampu();
    assert.equal(app.pengampuList.length, 1);
    assert.equal(app.pengampuList[0].id_dosen, 8);
    assert.deepEqual(metode, ['POST', 'PATCH']);
    app.requestJson = async () => ({ data: [] });
    await app.muatPengampu();
    assert.equal(app.kelasTersedia().length, 2);
});

for (const status of [0, 503, 409]) {
    test('respons ' + status + ' diperiksa ulang tanpa mengirim dua kali', async () => {
        const app = formKelasB();
        const calls = [];
        app.requestJson = async (url, opts) => {
            calls.push(url);
            if (opts?.method === 'POST') throw { status };
            return { data: [pengampu] };
        };
        await app.simpanPengampu();
        assert.deepEqual(calls, ['/pengampu', '/pengampu?id_paket=21']);
        assert.equal(app.modal.formPengampu, false);
        assert.equal(app.formError.umum, '');
        assert.equal(app.notifikasi.galat, '');
        assert.match(app.notifikasi.sukses, /tersimpan/);
    });
}

test('pengampu berbeda tidak dianggap berhasil dan kelas langsung terkunci', async () => {
    const app = formKelasB();
    app.requestJson = async (url, opts) => {
        if (opts) throw { status: 409 };
        return { data: [{ ...pengampu, id_dosen: 11 }] };
    };
    await app.simpanPengampu();
    assert.equal(app.notifikasi.sukses, '');
    assert.match(app.notifikasi.galat, /pengampu lain/);
    assert.equal(app.kelasTersedia().length, 0);
});

test('ketika konfirmasi juga gagal, pertahankan isian tanpa mengklaim sukses', async () => {
    const app = formKelasB();
    app.requestJson = async () => { throw { status: 503 }; };
    await app.simpanPengampu();
    assert.equal(app.modal.formPengampu, true);
    assert.equal(app.formPengampu.id_dosen, '7');
    assert.equal(app.notifikasi.sukses, '');
    assert.match(app.formError.umum, /belum terkonfirmasi/);
});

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

test('pengampu paket bisa disimpan tanpa kelas dan diedit kembali', async () => {
    const app = halaman();
    app.selectedPaketId = '21';
    app.paketList = [{ id: 21 }];
    app.bukaModalPengampuPaket();
    assert.equal(app.modal.formPengampu, true);
    app.formPengampu.id_dosen = '7';
    const calls = [];
    app.requestJson = async (url, opts) => {
        calls.push([url, opts?.method, opts?.body?.id_dosen]);
        return opts ? { data: { id: 21, id_dosen_utama: 7 } } : { data: [] };
    };
    await app.simpanPengampu();
    assert.deepEqual(calls, [['/paket/21/pengampu', 'PATCH', 7], ['/pengampu?id_paket=21', undefined, undefined]]);
    assert.equal(app.modal.formPengampu, false);
    app.bukaModalPengampuPaket();
    assert.equal(app.formPengampu.id_dosen, '7');
});

test('detail arsip menunggu konfirmasi dan memuat ulang kedua daftar setelah pulih', async () => {
    const app = halaman();
    let terbuka = false;
    app.$refs = {dialogArsip: {showModal() { terbuka = true; }, close() { terbuka = false; }}};
    const paket = {id: 17, kelas: []};
    let aktif = false;
    app.requestJson = async (url, opsi) => {
        if (url === '/arsip/17') return {data: paket};
        if (url === '/arsip/17/pulihkan') {
            assert.equal(opsi.method, 'PATCH');
            aktif = true;
            return {data: paket};
        }
        if (url === '/arsip?id_tahun_akademik=8&angkatan=2025') return {data: aktif ? [] : [paket]};
        if (url.startsWith('/paket?')) return {data: [paket]};
        throw new Error(url);
    };
    await app.pilihTab('arsip');
    assert.equal(app.arsipList.length, 1);
    await app.bukaArsip(paket);
    await app.konfirmasiArsip();
    assert.equal(aktif, false);
    assert.equal(terbuka, true);
    app.aksiArsip = 'pulih';
    await app.konfirmasiArsip();
    assert.equal(terbuka, false);
    assert.equal(app.arsipList.length, 0);
    assert.equal(app.paketList[0].id, 17);
});

test('konflik pemulihan tetap menampilkan arsip dan alasan penolakan', async () => {
    const app = halaman();
    app.arsipList = [{id: 8}];
    app.detailArsip = app.arsipList[0];
    app.aksiArsip = 'pulih';
    app.requestJson = async () => { throw {status: 409, message: 'Paket sudah aktif.'}; };
    await app.konfirmasiArsip();
    assert.equal(app.galatDetail, 'Paket sudah aktif.');
    assert.equal(app.arsipList.length, 1);
    assert.equal(app.submitting, false);
});

test('hapus permanen hanya dikirim setelah konfirmasi dan memperbarui daftar arsip', async () => {
    const app = halaman();
    const paket = {id: 19, kelas: []};
    app.arsipList = [paket];
    let dihapus = false;
    app.$refs = {dialogArsip: {showModal() {}, close() {}}};
    app.requestJson = async (url, opsi) => {
        if (url.startsWith('/arsip?')) return {data: []};
        assert.equal(url, '/arsip/19');
        if (!opsi) return {data: paket};
        assert.equal(opsi.method, 'DELETE');
        dihapus = true;
        return {data: null};
    };
    await app.bukaArsip(paket, 'hapus');
    assert.equal(dihapus, false);
    await app.konfirmasiArsip();
    assert.equal(dihapus, true);
    assert.equal(app.arsipList.length, 0);
});
