/*
 * Tangkap layar SI UKS untuk laporan KP.
 * Basis data: uks_uji_kp (data demo, dianonimkan sementara).
 * Jalankan: node tool/tangkap-layar.js
 *
 * Tinggi bidikan menyesuaikan tinggi halaman (bukan fullPage) supaya
 * sidebar tetap setinggi gambar dan tidak terpotong di tengah.
 */
const path = require('path');
const puppeteer = require('C:/Users/Mirafme/AppData/Local/npm-cache/_npx/668c188756b835f3/node_modules/puppeteer-core');

const BASE = 'http://127.0.0.1:8099';
const OUT = path.resolve(__dirname, '..', 'screenshot');
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const LEBAR = 1440;
const SKALA = 2;

const JEDA = (ms) => new Promise((r) => setTimeout(r, ms));

async function siapkanHalaman(page) {
  await page.setViewport({ width: LEBAR, height: 900, deviceScaleFactor: SKALA });
  await page.emulateMediaFeatures([
    { name: 'prefers-reduced-motion', value: 'reduce' },
    { name: 'prefers-color-scheme', value: 'light' },
  ]);
  await page.evaluateOnNewDocument(() => {
    try {
      localStorage.setItem('uks-sidebar-collapsed', 'false');
    } catch (e) {}
  });
}

async function matikanAnimasi(page) {
  await page.addStyleTag({
    content:
      '*,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;' +
      'transition-duration:0s!important;transition-delay:0s!important;caret-color:transparent!important}' +
      'html{scroll-behavior:auto!important}',
  });
  await page.evaluate(async () => {
    if (document.fonts && document.fonts.ready) {
      await document.fonts.ready;
    }
    window.scrollTo(0, 0);
  });
  await JEDA(900);
}

async function buka(page, url) {
  await page.goto(BASE + url, { waitUntil: 'networkidle2', timeout: 60000 });
  await matikanAnimasi(page);
}

async function masuk(page, username, password) {
  await buka(page, '/login');
  await page.type('#username', username, { delay: 20 });
  await page.type('#password', password, { delay: 20 });
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }),
    page.click('button[type="submit"]'),
  ]);
  await matikanAnimasi(page);
}

/**
 * Bidikan satu layar penuh: tinggi viewport disetel setinggi isi halaman
 * (dibatasi batasAtas) lalu dijepret tanpa scroll.
 */
async function tangkap(page, nama, batasAtas) {
  const tinggiIsi = await page.evaluate(() => document.documentElement.scrollHeight);
  const tinggi = Math.min(batasAtas || tinggiIsi, tinggiIsi);
  await page.setViewport({ width: LEBAR, height: tinggi, deviceScaleFactor: SKALA });
  await JEDA(700);
  const berkas = path.join(OUT, nama + '.png');
  await page.screenshot({ path: berkas, fullPage: false, type: 'png' });
  const judul = await page.evaluate(() => {
    const h = document.querySelector('h1');
    return h ? h.textContent.trim().replace(/\s+/g, ' ') : '(tanpa h1)';
  });
  console.log(
    `${nama}.png  ${LEBAR}x${tinggi} (isi ${tinggiIsi}) <- ${page.url()} | h1: ${judul}`
  );
  await page.setViewport({ width: LEBAR, height: 900, deviceScaleFactor: SKALA });
}

(async () => {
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
    // ---------- Sesi Petugas UKS ----------
    const ctxPetugas = await browser.createBrowserContext();
    const petugas = await ctxPetugas.newPage();
    await siapkanHalaman(petugas);

    await buka(petugas, '/login');
    await tangkap(petugas, 'layar-01-login', 1000);

    await petugas.type('#username', 'petugas', { delay: 20 });
    await petugas.type('#password', 'uks12345', { delay: 20 });
    await Promise.all([
      petugas.waitForNavigation({ waitUntil: 'networkidle2', timeout: 60000 }),
      petugas.click('button[type="submit"]'),
    ]);
    await matikanAnimasi(petugas);
    await tangkap(petugas, 'layar-02-dashboard-petugas', 2300);

    await buka(petugas, '/siswa');
    await tangkap(petugas, 'layar-03-daftar-siswa', 1900);

    await buka(petugas, '/layanan/baru?siswa=3');
    await tangkap(petugas, 'layar-04-form-layanan', 2100);

    await buka(petugas, '/siswa/3');
    await tangkap(petugas, 'layar-05-detail-siswa', 2800);

    await buka(petugas, '/presensi');
    await tangkap(petugas, 'layar-06-presensi', 1000);

    await buka(petugas, '/laporan?periode=2026-12-08');
    await tangkap(petugas, 'layar-07-laporan-harian', 2100);

    await buka(petugas, '/dashboard/analitik');
    await tangkap(petugas, 'layar-08-analitik', 1660);

    // ---------- Sesi Kepala UKS ----------
    const ctxKepala = await browser.createBrowserContext();
    const kepala = await ctxKepala.newPage();
    await siapkanHalaman(kepala);
    await masuk(kepala, 'kepala', 'uks12345');

    await buka(kepala, '/verifikasi');
    await tangkap(kepala, 'layar-09-verifikasi', 1350);

    await buka(kepala, '/master');
    await tangkap(kepala, 'layar-10-master', 1000);

    await ctxPetugas.close();
    await ctxKepala.close();
  } finally {
    await browser.close();
  }
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
