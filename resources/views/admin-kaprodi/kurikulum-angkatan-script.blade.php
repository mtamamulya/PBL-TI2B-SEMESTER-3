    const pilihan = $('pilihanAngkatan');
    let versiOpsi = 0, awal = [], siap = false;

    async function muatAngkatan(row) {
        const versi = ++versiOpsi;
        siap = false;
        $('btnSave').disabled = true;
        pilihan.innerHTML = '<p class="p-3 text-gray-500">Memuat angkatan...</p>';
        try {
            const query = row ? '?id_prodi=' + encodeURIComponent(row.id_prodi) : '';
            const hasil = await request('GET', URL_BASE + '/opsi-angkatan' + query);
            if (versi !== versiOpsi) return;
            if (!Array.isArray(hasil.data)) throw new Error('Daftar angkatan tidak tersedia. Coba muat ulang.');
            awal = [];
            const aktif = !row || row.status === 'aktif';
            pilihan.replaceChildren();
            if (!aktif || !hasil.data.length) {
                const pesan = document.createElement('p');
                pesan.className = 'p-3 text-gray-500';
                pesan.textContent = aktif ? 'Belum ada tahun masuk mahasiswa.' : 'Aktifkan kurikulum untuk menambah angkatan.';
                pilihan.append(pesan);
            }
            for (const item of hasil.data) {
                const tahun = Number(item.angkatan);
                const milik = row && String(item.id_kurikulum) === String(row.id);
                const lain = item.id_kurikulum && !milik;
                if (milik) awal.push(tahun);
                const baris = document.createElement('div');
                baris.className = 'flex items-center justify-between gap-2 p-3';
                const label = document.createElement('label');
                label.className = 'flex min-w-0 items-center gap-2';
                const cek = document.createElement('input');
                cek.type = 'checkbox';
                cek.value = tahun;
                cek.checked = !!milik;
                cek.disabled = !!lain || (!milik && (!aktif || !item.terdaftar));
                label.append(cek, String(tahun));
                const info = document.createElement('span');
                info.className = 'break-words text-xs text-gray-500';
                info.textContent = lain ? item.nama_kurikulum : (!item.terdaftar ? 'Tidak ada mahasiswa terdaftar' : '');
                label.append(info);
                baris.append(label);
                if (row && aktif && lain && item.terdaftar) {
                    cek.dataset.asal = item.id_kurikulum;
                    cek.dataset.nama = item.nama_kurikulum;
                    const pindah = document.createElement('button');
                    pindah.type = 'button';
                    pindah.className = 'shrink-0 text-xs font-semibold text-blue-700 hover:underline';
                    pindah.textContent = 'Pindahkan';
                    pindah.setAttribute('aria-label', 'Pindahkan angkatan ' + tahun);
                    pindah.addEventListener('click', () => {
                        cek.checked = !cek.checked;
                        pindah.textContent = cek.checked ? 'Batalkan' : 'Pindahkan';
                        pindah.setAttribute('aria-pressed', String(cek.checked));
                        info.textContent = (cek.checked ? 'Akan dipindahkan dari ' : '') + item.nama_kurikulum;
                    });
                    baris.append(pindah);
                }
                pilihan.append(baris);
            }
            awal.sort((a, b) => a - b);
            siap = true;
            $('btnSave').disabled = false;
        } catch (err) {
            if (versi !== versiOpsi) return;
            pilihan.textContent = 'Gagal memuat angkatan. Tutup dan buka kembali formulir.';
            showError(err.message);
        }
    }

    async function siapkanAngkatan(fd, nama) {
        if (!siap) return false;
        const dipilih = [], pindah = {}, perubahan = [];
        for (const cek of pilihan.querySelectorAll('input:checked')) {
            dipilih.push(Number(cek.value));
            if (cek.dataset.asal) {
                pindah[cek.value] = Number(cek.dataset.asal);
                perubahan.push(cek.value + ' dari ' + cek.dataset.nama + ' ke ' + nama);
            }
        }
        const lepas = awal.filter(th => !dipilih.includes(th));
        if (lepas.length) perubahan.push('Tanpa kurikulum setelah dilepas: ' + lepas.join(', '));
        const mundur = dipilih.filter(th => !awal.includes(th) && th < Number($('fYear').value));
        if (mundur.length) perubahan.push('Angkatan sebelum tahun terbit: ' + mundur.join(', '));
        if (perubahan.length && !await Kel1Dialog.tanya('Simpan perubahan angkatan?', perubahan.join('\n') +
            '\n\nKatalog dan riwayat yang ditampilkan kepada mahasiswa dapat berubah. Paket dan pengampu lama tetap tersimpan.', 'Simpan perubahan')) return false;
        fd.append('angkatan', JSON.stringify(dipilih));
        fd.append('angkatan_awal', JSON.stringify(awal));
        if (Object.keys(pindah).length) {
            fd.append('pindah_dari', JSON.stringify(pindah));
            fd.append('konfirmasi', '1');
        }
        return true;
    }
