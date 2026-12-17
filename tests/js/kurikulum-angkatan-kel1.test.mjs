import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const src = readFileSync(new URL('../../resources/views/admin-kaprodi/kurikulum-angkatan-script.blade.php', import.meta.url), 'utf8');

function elemen() {
    return {
        children: [], dataset: {},
        append(...items) { this.children.push(...items); },
        replaceChildren() { this.children = []; },
        setAttribute(key, value) { this[key] = value; },
        addEventListener(key, callback) { this[key] = callback; },
        querySelectorAll() {
            return this.children.map(row => row.children[0]?.children[0]).filter(input => input?.checked);
        },
    };
}

function form(setuju) {
    const fields = { pilihanAngkatan: elemen(), fYear: {value: '2026'}, btnSave: elemen() };
    const data = [
        { angkatan: 2026, terdaftar: true, id_kurikulum: null },
        { angkatan: 2025, terdaftar: true, id_kurikulum: 2, nama_kurikulum: 'Lama' },
        { angkatan: 2024, terdaftar: true, id_kurikulum: 1 },
    ];
    const fn = runInNewContext(src + '\n({muatAngkatan, siapkanAngkatan})', {
        $: id => fields[id], document: { createElement: elemen }, URL_BASE: '/kurikulum',
        request: async () => ({data}), Kel1Dialog: {tanya: async () => setuju}, showError: assert.fail,
    });
    return {...fn, fields, rows: () => fields.pilihanAngkatan.children};
}

test('tambah opsional, angkatan milik kurikulum lain terkunci', async () => {
    const f = form(true);
    await f.muatAngkatan(null);
    assert.equal(f.rows()[1].children[0].children[0].disabled, true);
    const fd = new FormData();
    assert.equal(await f.siapkanAngkatan(fd, 'Baru'), true);
    assert.equal(fd.get('angkatan'), '[]');
});

test('pemindahan dan pelepasan hanya diteruskan setelah konfirmasi', async () => {
    for (const setuju of [false, true]) {
        const f = form(setuju);
        await f.muatAngkatan({id:'1', status:'aktif', id_prodi: 1});
        f.rows()[1].children[1].click();
        f.rows()[2].children[0].children[0].checked = false;
        const fd = new FormData();
        assert.equal(await f.siapkanAngkatan(fd, 'Baru'), setuju);
        assert.equal(fd.get('pindah_dari'), setuju ? '{"2025":2}' : null);
        assert.equal(fd.get('angkatan_awal'), setuju ? '[2024]' : null);
        assert.equal(fd.get('angkatan'), setuju ? '[2025]' : null);
    }
});
