/*
 * Render wireframe antarmuka SI UKS menjadi PNG.
 *
 * Kanvas: 1280 x 800 CSS px, skala 2x (2560 x 1600 px).
 * Jalankan: node tool/tangkap-wireframe.js
 */
const fs = require('fs');
const path = require('path');
const puppeteer = require('C:/Users/Mirafme/AppData/Local/npm-cache/_npx/668c188756b835f3/node_modules/puppeteer-core');

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const SUMBER = path.resolve(__dirname, '..', 'wireframe');
const OUT = path.join(SUMBER, 'png');

const BERKAS = [
  '01-login.html',
  '02-dashboard-petugas.html',
  '03-daftar-siswa.html',
  '04-form-layanan.html',
  '05-detail-siswa.html',
  '06-laporan-analitik.html',
];

(async () => {
  fs.mkdirSync(OUT, { recursive: true });

  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: 'new',
    args: [
      '--hide-scrollbars',
      '--force-color-profile=srgb',
      '--font-render-hinting=none',
      '--disable-lcd-text',
      '--no-first-run',
      '--no-default-browser-check',
    ],
  });

  try {
    const page = await browser.newPage();
    await page.setViewport({ width: 1280, height: 800, deviceScaleFactor: 2 });
    await page.emulateMediaFeatures([
      { name: 'prefers-reduced-motion', value: 'reduce' },
      { name: 'prefers-color-scheme', value: 'light' },
    ]);

    for (const berkas of BERKAS) {
      const url = 'file:///' + path.join(SUMBER, berkas).replace(/\\/g, '/');
      await page.goto(url, { waitUntil: 'networkidle0', timeout: 30000 });
      await page.evaluate(async () => {
        if (document.fonts && document.fonts.ready) {
          await document.fonts.ready;
        }
      });

      const ukuran = await page.evaluate(() => {
        const de = document.documentElement;
        return {
          scrollW: de.scrollWidth,
          scrollH: de.scrollHeight,
          bodyW: document.body.scrollWidth,
          bodyH: document.body.scrollHeight,
        };
      });

      const nama = berkas.replace(/\.html$/, '') + '.png';
      await page.screenshot({
        path: path.join(OUT, nama),
        type: 'png',
        fullPage: false,
        clip: { x: 0, y: 0, width: 1280, height: 800 },
      });

      const lebih =
        ukuran.scrollW > 1280 || ukuran.scrollH > 800
          ? `  PERINGATAN meluber: ${ukuran.scrollW}x${ukuran.scrollH}`
          : '';
      console.log(`${nama}  2560x1600  (isi ${ukuran.scrollW}x${ukuran.scrollH})${lebih}`);
    }
  } finally {
    await browser.close();
  }
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
