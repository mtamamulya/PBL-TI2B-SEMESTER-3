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
