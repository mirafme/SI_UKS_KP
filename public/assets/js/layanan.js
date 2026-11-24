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

    function pesanField(field, teks) {
        var pesan = form.querySelector('[data-galat-pesan="' + field + '"]');

        if (!pesan) {
            return;
        }

        pesan.textContent = teks;
        pesan.hidden = teks === '';
    }

    function adaPilihan(pilihan) {
        var ada = false;

        Array.prototype.forEach.call(pilihan, function (select) {
            if (select.value !== '') {
                ada = true;
            }
        });

        return ada;
    }

    function tindakanObatDipilih() {
        var pilihanTindakan = form.querySelectorAll('.pilih-tindakan');
        var dipilih = false;

        Array.prototype.forEach.call(pilihanTindakan, function (select) {
            var opsi = select.options[select.selectedIndex];

            if (opsi && opsi.getAttribute('data-wajib-obat') === '1') {
                dipilih = true;
            }
        });

        return dipilih;
    }

    function syncPersyaratanPilihan() {
        var daftarTindakan = form.querySelectorAll('.pilih-tindakan');
        var daftarObat = form.querySelectorAll('.pilih-obat');
        var adaTindakan = adaPilihan(daftarTindakan);
        var perluObat = tindakanObatDipilih();
        var adaObat = adaPilihan(daftarObat);

        Array.prototype.forEach.call(daftarTindakan, function (select, indeks) {
            select.required = !adaTindakan && indeks === 0;
        });

        Array.prototype.forEach.call(daftarObat, function (select, indeks) {
            select.required = perluObat && !adaObat && indeks === 0;
        });

        var tandaWajibObat = form.querySelector('[data-obat-wajib-mark]');
        if (tandaWajibObat) {
            tandaWajibObat.hidden = !perluObat;
        }
    }

    function validasiSuhu() {
        var suhu = form.querySelector('#suhu');

        if (!suhu) {
            return;
        }

        var nilai = suhu.value.trim();
        var galat = '';

        if (nilai !== '' && !/^[0-9]+(?:\.[0-9]+)?$/.test(nilai)) {
            galat = 'Suhu tubuh harus berupa angka dengan titik desimal, contoh 36.5.';
        } else if (nilai !== '' && (Number(nilai) < 34 || Number(nilai) > 42)) {
            galat = 'Suhu tubuh harus antara 34.0 sampai 42.0 °C.';
        }

        suhu.setCustomValidity(galat);

        return galat;
    }

    var KELAS = {
        tindakan: 'pilih-tindakan',
        obat: 'pilih-obat',
        kategori: 'pilih-kategori'
    };

    var JUDUL = {
        tindakan: 'tindakan',
        obat: 'obat',
        kategori: 'kategori keluhan',
        gejala: 'gejala'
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

        syncPersyaratanPilihan();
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

    /* Membuat satu <option> dari jawaban tambah cepat. */
    function buatOpsi(data) {
        var opsi = document.createElement('option');

        opsi.value = String(data.id);
        opsi.textContent = data.nama;
        opsi.setAttribute('data-wajib-obat', data.wajib_obat ? '1' : '0');

        return opsi;
    }

    /* Mencari/membuat <optgroup> kategori sesuai kelompoknya. */
    function optgroupKategori(select, kelompok) {
        var grup = null;

        Array.prototype.forEach.call(select.querySelectorAll('optgroup'), function (g) {
            if (g.getAttribute('data-kelompok') === kelompok) {
                grup = g;
            }
        });

        if (!grup) {
            grup = document.createElement('optgroup');
            grup.label = kelompok;
            grup.setAttribute('data-kelompok', kelompok);
            select.appendChild(grup);
        }

        return grup;
    }

    /* Menyisipkan satu entri master baru ke semua pilihan yang sejenis. */
    function sisipkanPilihan(jenis, data) {
        var daftar = form.querySelectorAll('.' + KELAS[jenis]);

        Array.prototype.forEach.call(daftar, function (select) {
            var opsi = buatOpsi(data);

            if (jenis === 'kategori') {
                optgroupKategori(select, data.kelompok || 'Lain').appendChild(opsi);
            } else {
                select.appendChild(opsi);
            }
        });

        var sumber = form.querySelector('[data-sumber="' + jenis + '"]');

        if (sumber) {
            var opsiSumber = buatOpsi(data);

            if (jenis === 'kategori') {
                optgroupKategori(sumber, data.kelompok || 'Lain').appendChild(opsiSumber);
            } else {
                sumber.appendChild(opsiSumber);
            }
        }
    }

    /*
     * Gejala bukan <select> melainkan deretan kotak centang. Entri baru
     * disisipkan sebagai kotak centang yang langsung tercentang, supaya
     * petugas tidak perlu mencarinya lagi setelah menambah cepat.
     */
    function sisipkanGejala(data) {
        var wadah = form.querySelector('[data-wadah-gejala]');

        if (!wadah) {
            return;
        }

        var id = String(data.id);
        var sudah = wadah.querySelector('input[name="gejala[]"][value="' + id + '"]');

        if (sudah) {
            sudah.checked = true;

            return;
        }

        var label = document.createElement('label');
        label.className = 'flex cursor-pointer items-center gap-space-sm rounded-[10px] border border-input bg-card px-space-md py-space-sm text-body-md text-foreground transition-colors hover:bg-muted/60 has-[:checked]:border-primary has-[:checked]:bg-accent';

        var kotak = document.createElement('input');
        kotak.type = 'checkbox';
        kotak.name = 'gejala[]';
        kotak.value = id;
        kotak.checked = true;
        kotak.className = 'size-4 shrink-0 accent-[#264541]';

        var teks = document.createElement('span');
        teks.textContent = data.nama;

        label.appendChild(kotak);
        label.appendChild(teks);
        wadah.appendChild(label);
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

                if (jenis === 'gejala') {
                    sisipkanGejala(hasil.isi);
                } else {
                    sisipkanPilihan(jenis, hasil.isi);
                    pilihTerakhir(jenis, hasil.isi.id);
                    syncPersyaratanPilihan();
                }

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

            syncPersyaratanPilihan();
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

    form.addEventListener('change', function (event) {
        var elemen = event.target;
        var field = elemen.getAttribute('data-galat-field');

        var galatSuhu = validasiSuhu();
        syncPersyaratanPilihan();

        if (field === 'suhu' && galatSuhu !== '') {
            pesanField('suhu', galatSuhu);
        }

        if (field && elemen.checkValidity()) {
            pesanField(field, '');
        }

        if (field === 'tindakan' && adaPilihan(form.querySelectorAll('.pilih-tindakan'))) {
            pesanField('tindakan', '');
        }

        if (field === 'obat' && adaPilihan(form.querySelectorAll('.pilih-obat'))) {
            pesanField('obat', '');
        }
    });

    form.addEventListener('input', function (event) {
        var field = event.target.getAttribute('data-galat-field');

        var galatSuhu = validasiSuhu();

        if (field === 'suhu' && galatSuhu !== '') {
            pesanField('suhu', galatSuhu);
            return;
        }

        if (field && event.target.checkValidity()) {
            pesanField(field, '');
        }
    });

    form.addEventListener('invalid', function (event) {
        var elemen = event.target;
        var field = elemen.getAttribute('data-galat-field');

        if (!field) {
            return;
        }

        var teks = elemen.getAttribute('data-pesan-wajib') || 'Field ini wajib diisi.';

        if (field === 'suhu') {
            var nilai = elemen.value.trim();

            if (nilai === '') {
                teks = 'Suhu tubuh wajib diisi.';
            } else if (!/^[0-9]+(?:\.[0-9]+)?$/.test(nilai)) {
                teks = 'Suhu tubuh harus berupa angka dengan titik desimal, contoh 36.5.';
            } else if (Number(nilai) < 34 || Number(nilai) > 42) {
                teks = 'Suhu tubuh harus antara 34.0 sampai 42.0 °C.';
            }
        }

        pesanField(field, teks);
    }, true);

    form.addEventListener('submit', function (event) {
        validasiSuhu();
        syncPersyaratanPilihan();

        var siswa = form.querySelector('input[name="siswa_id"]');
        if (siswa && siswa.value.trim() === '') {
            pesanField('siswa_id', 'Siswa wajib dipilih.');
            event.preventDefault();
        }
    });

    /* Tekan Enter di isian tambah-cepat tidak mengirim seluruh form. */
    form.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.matches('[data-cepat-nama], [data-cepat-dosis]')) {
            event.preventDefault();
            tambahCepat(event.target.getAttribute('data-cepat-nama') || event.target.getAttribute('data-cepat-dosis'));
        }
    });

    validasiSuhu();
    syncPersyaratanPilihan();
})();
