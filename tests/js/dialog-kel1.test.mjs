import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import {runInNewContext} from 'node:vm';

const view = file => readFileSync(new URL('../../resources/views/' + file + '.blade.php', import.meta.url), 'utf8');
const script = view('admin-kaprodi/dialog-kel-1').split('<script>')[1].split('</script>')[0];

function setup() {
    const nodes = new Map();
    function get(id) {
        if (!nodes.has(id)) {
            nodes.set(id, Object.assign(new EventTarget(), {
                querySelector: get, focus() {}, style: {setProperty() {}},
                showModal() { this.open = true; },
                close() { this.open = false; this.dispatchEvent(new Event('close')); },
            }));
        }
        return nodes.get(id);
    }
    const context = {window: {}, document: {getElementById: get, querySelectorAll: () => [get('kel1-dialog')]}, $: get};
    runInNewContext(script, context);
    context.Kel1Dialog = context.window.Kel1Dialog;
    return {context, get, modal: context.Kel1Dialog};
}

test('dialog batal, tutup, konfirmasi, dan pesan galat', async () => {
    const {get, modal} = setup();
    for (const aksi of ['batal', 'tutup', 'ok']) {
        const result = modal.tanya('Hapus?', '<b>nama</b>', 'Hapus', 'hapus');
        assert.equal(get('kel1-pesan').textContent, '<b>nama</b>');
        assert.equal(await modal.tanya('Ganda'), false);
        if (aksi === 'tutup') get('kel1-dialog').close();
        else get('[data-' + aksi + ']').onclick();
        assert.equal(await result, aksi === 'ok');
    }
    modal.gagal('Gagal menyimpan');
    assert.equal(get('kel1-galat').hidden, false);
    get('button').onclick();
    assert.equal(get('kel1-galat').hidden, true);
});

test('hanya persetujuan perlu konfirmasi dan aksi setujui dikirim sekali', async () => {
    const {context, get} = setup();
    const source = view('kaprodi/tinjau-pengajuan');
    runInNewContext(source.slice(source.indexOf('const keputusan ='), source.indexOf('/* ---------------- Modal unggah tanda tangan')), context);
    const terkirim = [];
    function kirim(value) {
        const event = new Event('submit', {cancelable:true});
        event.submitter = {value, click: () => kirim(value)};
        if (get('form-keputusan').dispatchEvent(event)) terkirim.push(value);
    }
    kirim('revisi');
    kirim('tolak');
    kirim('setujui');
    get('[data-batal]').onclick();
    await new Promise(setImmediate);
    assert.deepEqual(terkirim, ['revisi', 'tolak']);
    kirim('setujui');
    kirim('setujui');
    get('[data-ok]').onclick();
    await new Promise(setImmediate);
    assert.deepEqual(terkirim, ['revisi', 'tolak', 'setujui']);
});

test('hapus mata kuliah hanya mengirim form setelah disetujui', async () => {
    const {context, get} = setup();
    const form = get('form');
    let jumlah = 0;
    form.dataset = {confirm:'Hapus mata kuliah?'};
    form.submit = () => jumlah++;
    context.document.querySelectorAll = () => [form];
    const source = view('admin-kaprodi/mata-kuliah');
    const start = source.indexOf("document.querySelectorAll('form[data-confirm]')");
    runInNewContext(source.slice(start, source.indexOf('\n    });', start) + 8), context);
    for (const aksi of ['batal', 'ok']) {
        assert.equal(form.dispatchEvent(new Event('submit', {cancelable:true})), false);
        get('[data-' + aksi + ']').onclick();
        await new Promise(setImmediate);
        assert.equal(jumlah, aksi === 'ok' ? 1 : 0);
    }
});
