import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const views = [
    'admin/kurikulum.blade.php',
    'kaprodi/kurikulum.blade.php',
];

function kirim(viewPath, responseBody) {
    const view = readFileSync(new URL(`../../resources/views/${viewPath}`, import.meta.url), 'utf8');
    const requestSource = view.match(/function request\(method, url, body\) \{[\s\S]*?\n    \}/);
    assert.ok(requestSource, `request handler missing in ${viewPath}`);
    const request = runInNewContext(`${requestSource[0]}\nrequest`, {
        CSRF: 'token',
        fetch: async () => ({
            ok: false,
            json: async () => responseBody,
        }),
    });

    return request('POST', '/kurikulum', null);
}

for (const viewPath of views) {
    test(`${viewPath} handles kurikulum request errors`, async (t) => {
        await t.test('uses the API message when validation errors are empty', async () => {
            await assert.rejects(
                kirim(viewPath, { message: 'Data prodi belum ada di database.', errors: {} }),
                { message: 'Data prodi belum ada di database.' },
            );
        });

        await t.test('shows the first validation message when available', async () => {
            await assert.rejects(
                kirim(viewPath, { message: 'Data tidak valid', errors: { tahun_terbit: ['Tahun terbit wajib diisi.'] } }),
                { message: 'Tahun terbit wajib diisi.' },
            );
        });
    });
}
