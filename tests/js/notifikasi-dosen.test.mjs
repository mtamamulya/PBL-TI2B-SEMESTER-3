import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const view = readFileSync(new URL('../../resources/views/dosen/notifikasi/index.blade.php', import.meta.url), 'utf8');
const script = view.split('<script>')[1].split('</script>')[0];

function halaman(fetch, daftar, assign = () => {}) {
    let buat;
    runInNewContext(script, {
        document: { addEventListener: (_, init) => init() },
        Alpine: { data: (_, factory) => { buat = factory; } },
        window: { location: { assign } },
        fetch,
    });
    return buat(daftar, { csrf: 'uji', urlBaca: '/notifikasi/__ID__/baca', urlSemua: '/notifikasi/baca-semua' });
}

const berhasil = () => Response.json({ success: true });

test('respons login atau kegagalan aplikasi tidak mengubah status baca', async () => {
    for (const respons of [new Response('<html>Login</html>'), Response.json({ success: false }), new Response(null, { status: 419 })]) {
        const app = halaman(() => respons, [{ unread: true }]);
        await app.tandaiSemua();
        assert.equal(app.belumDibaca, 1);
    }
});

test('klik ganda hanya mengirim satu permintaan dan kegagalan dapat dicoba lagi', async () => {
    let jumlah = 0;
    const app = halaman(async url => {
        assert.equal(url, '/notifikasi/baca-semua');
        if (++jumlah === 1) throw new Error('offline');
        return berhasil();
    }, [{ unread: true }, { unread: false }]);

    const pertama = app.tandaiSemua();
    assert.equal(app.menyimpan, true);
    assert.equal(app.belumDibaca, 1);
    await Promise.all([pertama, app.tandaiSemua()]);
    assert.equal(jumlah, 1);
    assert.equal(app.menyimpan, false);
    assert.ok(app.galat);
    await app.tandaiSemua();
    assert.equal(app.galat, '');
    assert.equal(app.belumDibaca, 0);
    await app.tandaiSemua();
    assert.equal(jumlah, 2);
});

test('tautan biasa tetap terbuka jika status gagal tersimpan dan klik tab baru tetap bawaan browser', async () => {
    const item = { id: 17, href: '/dosen/kegiatan/9', unread: true };
    const tujuan = [];
    const panggilan = [];
    const app = halaman((url, opsi) => {
        panggilan.push([url, opsi]);
        return panggilan.length === 1 ? new Response(null, { status: 500 }) : berhasil();
    }, [item], href => tujuan.push(href));

    let dicegah = 0;
    const preventDefault = () => { dicegah++; };
    await app.buka(item, { preventDefault });
    assert.equal(item.unread, true);
    assert.deepEqual(tujuan, [item.href]);
    const [url, opsi] = panggilan[0];
    assert.equal(url, '/notifikasi/17/baca');
    assert.equal(opsi.method, 'POST');
    assert.equal(opsi.headers['X-CSRF-TOKEN'], 'uji');
    assert.equal(opsi.keepalive, true);

    await app.buka(item, { ctrlKey: true, preventDefault });
    assert.equal(item.unread, false);
    assert.equal(dicegah, 1);
    assert.deepEqual(tujuan, [item.href]);
    await app.buka(item, { metaKey: true, preventDefault });
    assert.equal(panggilan.length, 2);
});

test('filter memakai jenis dari timeline dan mempertahankan kelompok waktu yang cocok', () => {
    const app = halaman(berhasil, [
        { type: 'tim', g: 'Hari ini', unread: false },
        { type: 'pengajuan', g: 'Kemarin', unread: true },
        { type: 'tim', g: 'Lebih lama', unread: true },
    ]);
    assert.deepEqual(Object.fromEntries(app.chip.map(c => [c.kunci, c.jumlah])), {
        semua: 3, belum: 2, pengajuan: 1, tim: 2,
    });
    app.filter = 'belum';
    assert.deepEqual(Array.from(app.grup, g => g.judul), ['Kemarin', 'Lebih lama']);
    app.filter = 'tim';
    assert.deepEqual(Array.from(app.grup, g => g.judul), ['Hari ini', 'Lebih lama']);
});

test('pesan kosong membedakan akun baru, filter kosong dan semua sudah dibaca', async () => {
    const app = halaman(berhasil, []);
    assert.match(app.pesanKosong, /akan muncul/);
    app.daftar.push({ type: 'tim', unread: true });
    app.filter = 'pengajuan';
    assert.equal(app.tampil.length, 0);
    assert.match(app.pesanKosong, /filter lain/);
    app.filter = 'belum';
    await app.tandaiSemua();
    assert.equal(app.tampil.length, 0);
    assert.match(app.pesanKosong, /sudah dibaca/);
});
