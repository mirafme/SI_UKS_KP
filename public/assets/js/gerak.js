/*
 * Pengendali gerak SI UKS.
 *
 * Prinsip:
 * - Hanya transform dan opacity, tidak menyentuh properti layout.
 * - Entrance di atas lipatan ditangani CSS di partials/head.php.
 * - Motion dipakai untuk blok yang baru terlihat saat menggulir.
 * - Lenis hanya aktif di perangkat berpointer presisi, bukan layar sentuh.
 * - Semua fitur berhenti saat prefers-reduced-motion: reduce.
 * - Tanpa JavaScript, konten tetap terlihat karena tidak ada opacity awal
 *   yang ditulis di CSS.
 */
(function () {
    'use strict';

    var Motion = window.Motion;
    var Lenis = window.Lenis;

    var mqReduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    var mqPointer = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : null;

    function kurangiGerak() {
        return !!(mqReduce && mqReduce.matches);
    }

    function pointerPresisi() {
        return !!(mqPointer && mqPointer.matches);
    }

    /*
     * Beri umpan balik angkat dan tekan pada tombol serta tautan berbentuk
     * kartu. Elemen kecil seperti ikon aksi dibiarkan, karena angkat 1px
     * pada kotak 32px terasa goyah.
     */
    function siapkanHover() {
        if (kurangiGerak() || !pointerPresisi()) {
            return;
        }

        var sasaran = document.querySelectorAll('main a[href], main button, main summary');
        for (var i = 0; i < sasaran.length; i++) {
            var el = sasaran[i];
            var kelas = typeof el.className === 'string' ? el.className : '';
            if (kelas.indexOf('rounded') === -1) {
                continue;
            }

            var kotak = el.getBoundingClientRect();
            if (kotak.height < 30 || kotak.width < 64) {
                continue;
            }

            el.setAttribute('data-gerak-angkat', '');
        }
    }

    /*
     * Ambil blok tingkat atas dari isi halaman. Semua template aplikasi
     * memakai satu div pembungkus di dalam #konten-utama, dengan anak-anak
     * berupa header, pita ringkasan, kartu, atau section.
     */
    function blokHalaman() {
        var main = document.getElementById('konten-utama');
        if (!main) {
            return [];
        }

        var bungkus = main.firstElementChild;
        if (!bungkus) {
            return [];
        }

        var akar = null;
        for (var i = 0; i < bungkus.children.length; i++) {
            if (bungkus.children[i].tagName === 'DIV') {
                akar = bungkus.children[i];
                break;
            }
        }

        var wadah = akar || bungkus;
        return Array.prototype.slice.call(wadah.children);
    }

    function tampilkanSemua(daftar) {
        for (var i = 0; i < daftar.length; i++) {
            daftar[i].__gerakTampil = true;
            daftar[i].style.opacity = '';
            daftar[i].style.transform = '';
            daftar[i].style.willChange = '';
        }
    }

    /*
     * Lompatan gulir instan (tautan jangkar di layar sentuh, Home/End, atau
     * pemulihan posisi gulir) bisa melewati blok tanpa pernah memicu inView.
     * Jaring ini menampilkan blok yang sudah terlewati supaya konten tidak
     * tertinggal tak terlihat.
     */
    function jaringGulir(daftar) {
        if (daftar.length === 0) {
            return;
        }

        var menunggu = false;
        var aktif = true;

        function bersihkan() {
            if (!aktif) {
                return;
            }
            aktif = false;
            window.removeEventListener('scroll', jadwal);
            window.removeEventListener('resize', jadwal);
        }

        function periksa() {
            var tinggi = window.innerHeight || document.documentElement.clientHeight;
            var sisa = 0;

            for (var i = 0; i < daftar.length; i++) {
                var el = daftar[i];

                if (el.__gerakTampil) {
                    continue;
                }

                if (el.getBoundingClientRect().top < tinggi * 0.5) {
                    el.__gerakTampil = true;
                    el.style.opacity = '';
                    el.style.transform = '';
                    el.style.willChange = '';
                } else {
                    sisa++;
                }
            }

            if (sisa === 0) {
                bersihkan();
            }
        }

        function jadwal() {
            if (menunggu) {
                return;
            }
            menunggu = true;
            window.requestAnimationFrame(function () {
                menunggu = false;
                periksa();
            });
        }

        window.addEventListener('scroll', jadwal, { passive: true });
        window.addEventListener('resize', jadwal);
    }

    /*
     * Blok ketiga dan seterusnya baru dimunculkan saat masuk viewport.
     * Blok yang sudah terlihat saat halaman dimuat tidak disentuh supaya
     * tidak ada kedipan.
     */
    function siapkanMasuk() {
        if (!Motion || !Motion.inView || !Motion.animate || kurangiGerak()) {
            return;
        }

        var blok = blokHalaman();
        var tinggi = window.innerHeight || document.documentElement.clientHeight;
        var disembunyikan = [];

        for (var i = 2; i < blok.length; i++) {
            var el = blok[i];
            if (!el || el.nodeType !== 1) {
                continue;
            }

            var kotak = el.getBoundingClientRect();
            if (kotak.top < tinggi * 0.92) {
                continue;
            }

            el.style.opacity = '0';
            el.style.willChange = 'opacity';
            disembunyikan.push(el);
        }

        if (disembunyikan.length === 0) {
            return;
        }

        disembunyikan.forEach(function (el, i) {
            var sudahTampil = false;
            var hentikan;

            hentikan = Motion.inView(el, function () {
                if (sudahTampil) {
                    return;
                }
                sudahTampil = true;

                if (hentikan) {
                    hentikan();
                }

                /* Jaring gulir mungkin sudah menampilkan blok ini. */
                if (el.__gerakTampil) {
                    return;
                }
                el.__gerakTampil = true;

                Motion.animate(el, {
                    opacity: [0, 1],
                    y: [8, 0]
                }, {
                    duration: 0.35,
                    delay: Math.min(i, 3) * 0.04,
                    ease: [0.16, 1, 0.3, 1],
                    onComplete: function () {
                        /* Motion menulis nilai akhir setelah callback selesai;
                           bersihkan satu frame kemudian. */
                        window.requestAnimationFrame(function () {
                            el.style.opacity = '';
                            el.style.transform = '';
                            el.style.willChange = '';
                        });
                    }
                });
            }, {
                amount: 0.12
            });
        });

        jaringGulir(disembunyikan);

        /* Jaring pengaman: konten tidak boleh tertinggal tak terlihat. */
        window.setTimeout(function () {
            var tersisa = [];
            for (var i = 0; i < disembunyikan.length; i++) {
                if (disembunyikan[i].style.opacity === '0') {
                    tersisa.push(disembunyikan[i]);
                }
            }
            tampilkanSemua(tersisa);
        }, 4000);

        window.addEventListener('beforeprint', function () {
            tampilkanSemua(disembunyikan);
        });
    }

    /*
     * Penanda bagian aktif di navigasi analitik. Memakai IntersectionObserver,
     * bukan listener scroll.
     */
    function siapkanScrollspy() {
        var nav = document.querySelector('nav[aria-label="Bagian analitik"]');
        if (!nav || !('IntersectionObserver' in window)) {
            return;
        }

        var tautan = nav.querySelectorAll('a[href^="#"]');
        var peta = {};
        var bagian = [];

        for (var i = 0; i < tautan.length; i++) {
            var id = tautan[i].getAttribute('href').slice(1);
            var target = id ? document.getElementById(id) : null;
            if (!target) {
                continue;
            }
            peta[id] = tautan[i];
            bagian.push(target);
        }

        if (bagian.length === 0) {
            return;
        }

        var aktif = null;
        var kunciSampai = 0;

        function tandai(id) {
            if (id === aktif) {
                return;
            }
            aktif = id;

            Object.keys(peta).forEach(function (kunci) {
                var tautanBagian = peta[kunci];

                if (kunci === id) {
                    tautanBagian.setAttribute('aria-current', 'location');
                } else {
                    tautanBagian.removeAttribute('aria-current');
                }
            });
        }

        var pengamat = new IntersectionObserver(function (entries) {
            /* Jangan biarkan penanda melompat-lompat saat gulir animasi
               melewati bagian lain menuju bagian yang diklik. */
            if (Date.now() < kunciSampai) {
                return;
            }

            var terlihat = [];

            for (var i = 0; i < entries.length; i++) {
                if (entries[i].isIntersecting) {
                    terlihat.push(entries[i]);
                }
            }

            if (terlihat.length === 0) {
                return;
            }

            terlihat.sort(function (a, b) {
                return a.boundingClientRect.top - b.boundingClientRect.top;
            });

            tandai(terlihat[0].target.id);
        }, {
            rootMargin: '-96px 0px -62% 0px',
            threshold: 0
        });

        bagian.forEach(function (el) {
            pengamat.observe(el);
        });

        nav.addEventListener('click', function (event) {
            var tautanDiklik = event.target.closest ? event.target.closest('a[href^="#"]') : null;
            if (!tautanDiklik) {
                return;
            }

            var id = tautanDiklik.getAttribute('href').slice(1);
            if (peta[id]) {
                kunciSampai = Date.now() + 800;
                tandai(id);
            }
        });
    }

    var lenis = null;
    var pengamatKunci = null;

    function hentikanLenis() {
        if (pengamatKunci) {
            pengamatKunci.disconnect();
            pengamatKunci = null;
        }

        if (lenis) {
            lenis.destroy();
            lenis = null;
            window.uksLenis = null;
        }
    }

    /*
     * Lenis hanya untuk roda mouse. Perangkat sentuh tetap memakai scroll
     * native, dan pengguna yang memilih gerak minimal tidak mendapatkannya.
     */
    function jalankanLenis() {
        if (!Lenis || kurangiGerak() || !pointerPresisi()) {
            hentikanLenis();
            return;
        }

        if (lenis) {
            return;
        }

        try {
            lenis = new Lenis({
                autoRaf: true,
                lerp: 0.12,
                smoothWheel: true,
                /*
                 * Lenis membaca scroll-margin-top pada section tujuan, jadi
                 * offset tambahan tidak diperlukan. Native anchor di perangkat
                 * sentuh memakai nilai yang sama, sehingga posisi akhirnya
                 * konsisten di kedua mode.
                 */
                anchors: true
            });
        } catch (error) {
            lenis = null;
            return;
        }

        window.uksLenis = lenis;

        /* Saat sidebar mobile mengunci body, hentikan gulir di belakangnya. */
        if ('MutationObserver' in window) {
            pengamatKunci = new MutationObserver(function () {
                if (!lenis) {
                    return;
                }

                if (document.body.classList.contains('overflow-hidden')) {
                    lenis.stop();
                } else {
                    lenis.start();
                }
            });

            pengamatKunci.observe(document.body, {
                attributes: true,
                attributeFilter: ['class']
            });
        }
    }

    /*
     * Tailwind versi peramban membangun utility secara asinkron. Entrance
     * dan hover bergantung pada ukuran kotak yang sudah bergaya, jadi tunggu
     * sampai utility dasar benar-benar berlaku. Bila tidak pernah siap,
     * konten dibiarkan terlihat: lebih baik tanpa animasi daripada tersembunyi.
     */
    function siapkanSaatGayaSiap() {
        if (kurangiGerak()) {
            return;
        }

        var probe = document.createElement('span');
        probe.className = 'hidden';
        probe.setAttribute('aria-hidden', 'true');
        document.body.appendChild(probe);

        var percobaan = 0;
        var batas = 90;

        (function cek() {
            var siap = window.getComputedStyle(probe).display === 'none';

            if (!siap && percobaan < batas) {
                percobaan++;
                window.requestAnimationFrame(cek);
                return;
            }

            if (probe.parentNode) {
                probe.parentNode.removeChild(probe);
            }

            siapkanHover();

            if (siap) {
                siapkanMasuk();
            }
        })();
    }

    function pantauPreferensi() {
        var ubah = function () {
            jalankanLenis();
        };

        if (mqReduce) {
            if (mqReduce.addEventListener) {
                mqReduce.addEventListener('change', ubah);
            } else if (mqReduce.addListener) {
                mqReduce.addListener(ubah);
            }
        }

        if (mqPointer) {
            if (mqPointer.addEventListener) {
                mqPointer.addEventListener('change', ubah);
            } else if (mqPointer.addListener) {
                mqPointer.addListener(ubah);
            }
        }
    }

    siapkanScrollspy();
    jalankanLenis();
    pantauPreferensi();
    siapkanSaatGayaSiap();
})();
