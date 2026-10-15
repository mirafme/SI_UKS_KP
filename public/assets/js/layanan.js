/*
 * Skrip form Catat Layanan.
 *
 * Dua hal yang dikerjakan di sini, keduanya bersifat menambah kenyamanan:
 *   1. Tambah/hapus baris tindakan dan obat.
 *   2. Tambah-cepat entri master tanpa memuat ulang halaman, supaya isian
 *      yang sudah diketik tidak hilang.
 *
 * Tanpa JavaScript pun form tetap bisa dipakai: satu baris tindakan dan satu
 * baris obat sudah digambar di server.
 */
(function () {
    'use strict';

    var form = document.querySelector('[data-form-layanan]');

    if (!form) {
        return;
    }

    var tokenEl = form.querySelector('input[name="csrf_token"]');
    var token = tokenEl ? tokenEl.value : '';
    var kelasInput = form.dataset.kelas || '';
    var counter = 1000;

    var KELAS = {
        tindakan: 'pilih-tindakan',
        obat: 'pilih-obat',
        kategori: 'pilih-kategori'
    };

    var JUDUL = {
        tindakan: 'tindakan',
        obat: 'obat',
        kategori: 'kategori keluhan'
    };

    /* Daftar pilihan untuk baris baru, diambil dari select sumber di server. */
    function pilihan(jenis) {
        var sumber = form.querySelector('[data-sumber="' + jenis + '"]');

        return sumber ? sumber.innerHTML : '';
    }

    /* Ikon tong sampah ditiru dari baris yang sudah ada supaya tidak perlu
       menyimpan SVG di berkas ini. */
    function ikonHapus() {
        var contoh = form.querySelector('[data-hapus]');

        return contoh ? contoh.innerHTML : 'Hapus';
    }

    function tombolHapus() {
        var hapus = document.createElement('button');

        hapus.type = 'button';
        hapus.setAttribute('data-hapus', '');
        hapus.className = 'flex h-[42px] shrink-0 items-center justify-center rounded-[10px] border border-border text-muted-foreground transition-colors hover:bg-muted hover:text-destructive';
        hapus.title = 'Hapus baris';
        hapus.innerHTML = ikonHapus();

        return hapus;
    }

    function tambahBaris(jenis) {
        var wadah = document.getElementById('wadah-' + jenis);

        if (!wadah) {
            return;
        }

        counter += 1;

        var n = counter;
        var div = document.createElement('div');

        if (jenis === 'obat') {
            div.className = 'grid grid-cols-1 gap-space-sm sm:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_42px]';
            div.innerHTML =
                '<select name="obat[' + n + ']" class="' + kelasInput + ' ' + KELAS.obat + '">' + pilihan('obat') + '</select>'
                + '<input name="dosis[' + n + ']" type="text" maxlength="60" placeholder="Dosis" class="' + kelasInput + '">';
        } else {
            div.className = 'flex items-center gap-space-sm';
            div.innerHTML =
                '<select name="tindakan[' + n + ']" class="' + kelasInput + ' ' + KELAS.tindakan + '">' + pilihan('tindakan') + '</select>';
        }

        div.appendChild(tombolHapus());
        wadah.appendChild(div);

        var select = div.querySelector('select');

        if (select) {
            select.focus();
        }
    }

    function kosongkanBaris(baris) {
        var select = baris.querySelector('select');
        var dosis = baris.querySelector('input[name^="dosis"]');

        if (select) {
            select.value = '';
        }

        if (dosis) {
            dosis.value = '';
        }
    }

    /* Menyisipkan satu entri master baru ke semua pilihan yang sejenis. */
    function sisipkanPilihan(jenis, data) {
        var daftar = form.querySelectorAll('.' + KELAS[jenis]);

        Array.prototype.forEach.call(daftar, function (select) {
            var opsi = document.createElement('option');

            opsi.value = String(data.id);
            opsi.textContent = data.nama;
            select.appendChild(opsi);
        });

        var sumber = form.querySelector('[data-sumber="' + jenis + '"]');

        if (sumber) {
            var opsiSumber = document.createElement('option');

            opsiSumber.value = String(data.id);
            opsiSumber.textContent = data.nama;
            sumber.appendChild(opsiSumber);
        }
    }

    /* Baris terakhir yang terlihat dipakai sebagai tempat memilih entri baru. */
    function pilihTerakhir(jenis, id) {
        var daftar = form.querySelectorAll('.' + KELAS[jenis]);
        var terakhir = daftar[daftar.length - 1];

        if (terakhir) {
            terakhir.value = String(id);
        }
    }

    function pesanCepat(jenis, teks, berhasil) {
        var kotak = form.querySelector('[data-cepat-pesan="' + jenis + '"]');

        if (!kotak) {
            return;
        }

        kotak.textContent = teks;
        kotak.className = 'mt-space-2xs text-label-md ' + (berhasil ? 'text-primary' : 'text-destructive');
    }

    function tambahCepat(jenis) {
        var namaEl = form.querySelector('[data-cepat-nama="' + jenis + '"]');
        var dosisEl = form.querySelector('[data-cepat-dosis="' + jenis + '"]');
        var nama = namaEl ? namaEl.value.trim() : '';

        if (nama === '') {
            pesanCepat(jenis, 'Isi nama ' + JUDUL[jenis] + ' lebih dulu.', false);

            if (namaEl) {
                namaEl.focus();
            }

            return;
        }

        var data = new FormData();

        data.append('csrf_token', token);
        data.append('jenis', jenis);
        data.append('nama', nama);

        if (dosisEl && dosisEl.value.trim() !== '') {
            data.append('dosis', dosisEl.value.trim());
        }

        fetch('/layanan/cepat', {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'fetch' }
        })
            .then(function (respons) {
                return respons.json().then(function (isi) {
                    return { ok: respons.ok, isi: isi };
                });
            })
            .then(function (hasil) {
                if (!hasil.ok || !hasil.isi || hasil.isi.ok !== true) {
                    throw new Error(hasil.isi && hasil.isi.pesan ? hasil.isi.pesan : 'Gagal menyimpan.');
                }

                sisipkanPilihan(jenis, hasil.isi);
                pilihTerakhir(jenis, hasil.isi.id);

                if (namaEl) {
                    namaEl.value = '';
                }

                if (dosisEl) {
                    dosisEl.value = '';
                }

                pesanCepat(jenis, hasil.isi.baru
                    ? hasil.isi.nama + ' ditambahkan ke daftar.'
                    : hasil.isi.nama + ' sudah ada di daftar, langsung dipilih.', true);
            })
            .catch(function (galat) {
                pesanCepat(jenis, galat.message, false);
            });
    }

    form.addEventListener('click', function (event) {
        var hapus = event.target.closest('[data-hapus]');

        if (hapus) {
            var baris = hapus.parentElement;
            var wadah = baris ? baris.parentElement : null;

            if (baris && wadah && wadah.querySelectorAll('[data-hapus]').length > 1) {
                baris.remove();
            } else if (baris) {
                // Sisakan satu baris kosong; jangan sampai wadahnya hilang.
                kosongkanBaris(baris);
            }

            return;
        }

        var tambah = event.target.closest('[data-tambah]');

        if (tambah) {
            tambahBaris(tambah.getAttribute('data-tambah'));

            return;
        }

        var cepat = event.target.closest('[data-cepat]');

        if (cepat) {
            tambahCepat(cepat.getAttribute('data-cepat'));
        }
    });

    /* Tekan Enter di isian tambah-cepat tidak mengirim seluruh form. */
    form.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.matches('[data-cepat-nama], [data-cepat-dosis]')) {
            event.preventDefault();
            tambahCepat(event.target.getAttribute('data-cepat-nama') || event.target.getAttribute('data-cepat-dosis'));
        }
    });
})();
