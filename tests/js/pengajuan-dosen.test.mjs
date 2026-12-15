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
