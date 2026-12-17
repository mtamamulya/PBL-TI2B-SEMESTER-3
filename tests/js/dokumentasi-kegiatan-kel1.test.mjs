import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const view = readFileSync(new URL('../../resources/views/admin-kaprodi/dokumentasi-kegiatan.blade.php', import.meta.url), 'utf8');
const script = view.split('<script>')[1].split('</script>')[0];

function halaman() {
    const app = runInNewContext(script + '\ndokumentasiKel1()', { FormData });
    app.$refs = { pilih: { value: '' } };
    app.base = '/admin/kegiatan/12/dokumentasi';
    return app;
}

test('batas gabungan memperhitungkan arsip lama dan ukuran per file', () => {
    const app = halaman();
    app.arsip = Array(4).fill({});
    const foto = { name: 'foto.jpg', size: 10 * 1024 * 1024 };
    app.pilih({ files: [foto, {name: 'laporan.pdf', size: 25}] });
    assert.equal(app.pilihan.length, 0);
    app.pilih({ files: [{...foto, size: foto.size + 1}] });
    assert.equal(app.pilihan.length, 0);
    app.pilih({ files: [foto] });
    assert.equal(app.pilihan.length, 1);
});

test('unggahan berurutan hanya mengulang file yang belum berhasil', async () => {
    const app = halaman();
    const arsip = [];
    app.pilih({ files: ['a.png', 'b.pdf'].map(name => new File(['isi'], name)) });
    app.pilihan[1].keterangan = 'Laporan';
    let gagal = true;
    app.kirim = async (url, method, body) => {
        if (!method) return {berkas: arsip, batas: 5, boleh_unggah: true};
        const nama = body.get('file').name;
        if (nama === 'b.pdf' && gagal) throw new Error('Gagal mengunggah');
        arsip.push([nama, body.get('keterangan')]);
    };
    await app.unggah();
    assert.equal(app.pilihan.length, 1);
    assert.match(app.galat, /1 dari 2/);
    gagal = false;
    await app.unggah();
    assert.deepEqual(arsip, [['a.png', ''], ['b.pdf', 'Laporan']]);
    assert.equal(app.pilihan.length, 0);
});
