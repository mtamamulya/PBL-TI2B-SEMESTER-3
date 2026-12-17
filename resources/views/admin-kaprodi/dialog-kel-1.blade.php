<style>
    #kel1-dialog { width:min(28rem,calc(100% - 2rem)); max-height:90vh; margin:auto; padding:0; border:0; border-radius:12px; color:#18181b; background:white; }
    #kel1-dialog::backdrop { background:rgb(10 10 10 / .45); }
    #kel1-dialog [data-ok] { background:var(--kel1-warna); }
    #kel1-dialog button:focus-visible { outline:2px solid #226cff; outline-offset:3px; }
    dialog.kel1-cadangan:not([open]) { display:none !important; }
    dialog.kel1-cadangan[open] { position:fixed; inset:0; margin:auto; height:fit-content; z-index:10001; box-shadow:0 0 0 100vmax rgb(10 10 10 / .45); }
</style>
<dialog id="kel1-dialog" aria-labelledby="kel1-judul" aria-describedby="kel1-pesan">
    <div class="p-5 sm:p-6">
        <h2 id="kel1-judul" class="text-lg font-semibold" style="color:var(--kel1-warna)"></h2>
        <p id="kel1-pesan" class="mt-3 whitespace-pre-line text-sm leading-6 text-gray-600" style="overflow-wrap:anywhere"></p>
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <button type="button" data-batal class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50">Batal</button>
            <button type="button" data-ok class="rounded-lg px-4 py-2 text-sm font-semibold text-white hover:brightness-95"></button>
        </div>
    </div>
</dialog>
<div id="kel1-galat" hidden role="alert" class="fixed rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-lg" style="z-index:10002;top:5rem;right:1rem;width:min(28rem,calc(100% - 2rem));overflow-wrap:anywhere">
    <button type="button" class="float-right ml-3 px-2 font-bold" aria-label="Tutup pesan kesalahan">×</button>
    <span></span>
</div>
<script>
(() => {
    const dialog = document.getElementById('kel1-dialog');
    const batal = dialog.querySelector('[data-batal]');
    const ok = dialog.querySelector('[data-ok]');
    const galat = document.getElementById('kel1-galat');
    galat.querySelector('button').onclick = () => { galat.hidden = true; };

    // Tetap gunakan isi dan tombol dialog halaman jika browser belum mendukung showModal.
    document.querySelectorAll('dialog').forEach(el => {
        if (typeof el.showModal === 'function') return;
        el.classList.add('kel1-cadangan');
        el.setAttribute('role', 'dialog');
        let asal;
        el.showModal = () => {
            asal = document.activeElement;
            el.setAttribute('open', '');
            el.setAttribute('aria-modal', 'true');
            el.querySelector('button:not([hidden]),input,select')?.focus();
        };
        el.close = () => {
            el.removeAttribute('open');
            el.removeAttribute('aria-modal');
            asal?.focus();
            el.dispatchEvent(new Event('close'));
        };
        el.addEventListener('keydown', event => {
            if (event.key === 'Escape' && el.dispatchEvent(new Event('cancel', {cancelable:true}))) el.close();
        });
        document.addEventListener('click', event => {
            if (el.hasAttribute('open') && !el.contains(event.target)) {
                event.preventDefault();
                event.stopPropagation();
            }
        }, true);
    });

    // Escape hanya menutup konfirmasi teratas, termasuk saat form kurikulum masih terbuka.
    dialog.addEventListener('keydown', e => {
        if (e.key === 'Escape') e.stopPropagation();
    });
    batal.onclick = () => dialog.close();
    dialog.onclick = e => { if (e.target === dialog) dialog.close(); };
    const warna = {hapus:'#b91c1c', peringatan:'#b45309', setuju:'#1d4ed8', info:'#1d4ed8'};
    let menunggu = false;
    function tanya(judul, pesan, label, jenis = 'peringatan') {
        if (menunggu) return Promise.resolve(false);
        menunggu = true;
        dialog.style.setProperty('--kel1-warna', warna[jenis]);
        document.getElementById('kel1-judul').textContent = judul;
        document.getElementById('kel1-pesan').textContent = pesan;
        batal.hidden = jenis === 'info';
        ok.textContent = label;
        return new Promise(resolve => {
            let lanjut = false;
            ok.onclick = () => { lanjut = true; dialog.close(); };
            dialog.addEventListener('close', () => {
                menunggu = false;
                resolve(lanjut);
            }, {once:true});
            dialog.showModal();
            (batal.hidden ? ok : batal).focus();
        });
    }
    window.Kel1Dialog = {
        tanya,
        info: (judul, pesan) => tanya(judul, pesan, 'Tutup', 'info'),
        gagal(pesan) {
            galat.querySelector('span').textContent = pesan;
            galat.hidden = false;
        },
    };
})();
</script>
