(function () {
    'use strict';

    var button = document.getElementById('salin-laporan-whatsapp');
    var preview = document.getElementById('pratinjau-laporan-whatsapp');
    var status = document.getElementById('status-salin-whatsapp');

    if (!button || !preview || !status) {
        return;
    }

    function salinDenganFallback() {
        var salinan = document.createElement('textarea');
        salinan.value = preview.value;
        salinan.setAttribute('readonly', '');
        salinan.style.position = 'fixed';
        salinan.style.opacity = '0';
        document.body.appendChild(salinan);

        try {
            salinan.select();
            return document.execCommand('copy');
        } catch (error) {
            return false;
        } finally {
            document.body.removeChild(salinan);
        }
    }

    button.addEventListener('click', function () {
        var hasil = navigator.clipboard && navigator.clipboard.writeText
            ? navigator.clipboard.writeText(preview.value).catch(function () {
                return salinDenganFallback();
            })
            : Promise.resolve(salinDenganFallback());

        hasil.then(function (berhasil) {
            if (berhasil === false) {
                throw new Error('Clipboard tidak tersedia');
            }
            status.textContent = 'Tersalin';
            window.setTimeout(function () {
                status.textContent = '';
            }, 2000);
        }).catch(function () {
            status.textContent = 'Gagal menyalin. Pilih dan salin teks pada pratinjau.';
        });
    });
})();
