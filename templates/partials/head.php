<?php
/** @var string $title */
$title = $title ?? (string) config('app_name');
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e((string) config('app_full_name')) ?>">
<meta name="author" content="<?= e((string) config('author')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap">

<script src="<?= e(asset('js/tailwind.js')) ?>"></script>
<style type="text/tailwindcss">
    /*
     * Token desain SI UKS.
     *
     * Sumber tunggal untuk warna, jarak, tipografi, dan shadow.
     * Warna memakai HEX dari palet yang disetujui, format yang mudah dibaca
     * dan dirawat (bukan oklch).
     *
     * Skala jarak dan tipografi diambil dari desain (ekspor Stitch), sedangkan
     * nilainya tetap mengikuti palet SI UKS.
     */
    @theme {
        /* --- Tipografi --- */
        --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
        --font-mono: "JetBrains Mono", ui-monospace, SFMono-Regular, monospace;

        --text-headline-xl: 2rem;
        --text-headline-xl--line-height: 2.5rem;
        --text-headline-xl--font-weight: 700;

        --text-headline-lg: 1.5rem;
        --text-headline-lg--line-height: 2rem;
        --text-headline-lg--font-weight: 600;

        --text-headline-md: 1.25rem;
        --text-headline-md--line-height: 1.75rem;
        --text-headline-md--font-weight: 600;

        --text-headline-sm: 1.125rem;
        --text-headline-sm--line-height: 1.5rem;
        --text-headline-sm--font-weight: 600;

        --text-body-lg: 1rem;
        --text-body-lg--line-height: 1.5rem;

        --text-body-md: 0.875rem;
        --text-body-md--line-height: 1.375rem;

        --text-body-sm: 0.8125rem;
        --text-body-sm--line-height: 1.25rem;

        --text-label-lg: 0.875rem;
        --text-label-lg--line-height: 1.25rem;
        --text-label-lg--font-weight: 600;

        --text-label-md: 0.8125rem;
        --text-label-md--line-height: 1.125rem;
        --text-label-md--font-weight: 500;

        --text-label-sm: 0.75rem;
        --text-label-sm--line-height: 1rem;
        --text-label-sm--font-weight: 500;

        --text-code-md: 0.875rem;
        --text-code-md--line-height: 1.25rem;
        --text-code-md--font-weight: 500;

        --text-code-sm: 0.75rem;
        --text-code-sm--line-height: 1rem;
        --text-code-sm--font-weight: 500;

        /* --- Jarak --- */
        --spacing-gutter: 1.5rem;
        --spacing-margin: 1.75rem;
        --spacing-space-2xs: 0.25rem;
        --spacing-space-xs: 0.375rem;
        --spacing-space-sm: 0.5rem;
        --spacing-space-md: 0.75rem;
        --spacing-space-lg: 1rem;
        --spacing-space-xl: 1.5rem;
        --spacing-space-2xl: 2rem;
        --spacing-space-3xl: 2.5rem;

        /*
         * Kartu memakai radius 12px supaya tidak terasa seperti balon.
         * Input dan tombol memakai rounded-[10px] secara eksplisit;
         * chip status tetap pill.
         */
        --radius-2xl: 0.75rem;

        /* --- Warna: permukaan --- */
        --color-background: #F6F9F5;
        --color-foreground: #1F2E2B;
        --color-card: #FFFFFF;
        --color-card-foreground: #1F2E2B;

        /* --- Warna: primer (dark teal) --- */
        --color-primary: #264541;
        --color-primary-foreground: #FFFFFF;
        --color-primary-hover: #1C3432;

        /* --- Warna: aksen sage --- */
        --color-sage: #B4C7B4;
        --color-sage-soft: #C3D0B6;

        /* --- Warna: netral lembut --- */
        --color-muted: #EDF2EA;
        --color-muted-foreground: #5F665E;
        --color-secondary: #EDF2EA;
        --color-secondary-foreground: #1F2E2B;
        --color-accent: #E3EDE0;
        --color-accent-foreground: #1F2E2B;

        /* --- Warna: garis, input, fokus --- */
        --color-border: #E2E8E0;
        --color-input: #E2E8E0;
        --color-ring: #264541;

        /* --- Warna: bahaya --- */
        --color-destructive: #9B3B2A;
        --color-destructive-foreground: #FFFFFF;

        /* --- Warna: status tindak lanjut --- */
        --color-uks-bg: #E1EDEA;
        --color-uks-fg: #264541;
        --color-kamar-bg: #F7EEDD;
        --color-kamar-fg: #8A6D1F;
        --color-rujuk-bg: #F6E3DE;
        --color-rujuk-fg: #9B3B2A;
        --color-belum-bg: #FEF3C7;
        --color-belum-fg: #B45309;
        --color-belum-dot: #F59E0B;
        --color-belum-line: #D97706;

        /* --- Shadow tipis; kartu statis cukup memakai garis 1px --- */
        --shadow-soft: 0 1px 2px rgb(38 69 65 / 0.05), 0 2px 6px rgb(38 69 65 / 0.04);
        --shadow-card: 0 1px 2px rgb(38 69 65 / 0.04);
    }

    @layer base {
        * {
            border-color: var(--color-border);
        }
    }
</style>

<style>
    /*
     * Lapisan gerak SI UKS.
     *
     * Hanya transform dan opacity. Entrance di atas lipatan memakai animasi
     * CSS, jadi konten tetap terlihat walau JavaScript gagal dimuat.
     * Semua gerak berhenti saat pengguna memilih gerak minimal.
     */
    @keyframes uks-masuk {
        from {
            opacity: 0;
            transform: translate3d(0, 6px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes uks-kata {
        from {
            opacity: 0;
            transform: translate3d(0, 8px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    /*
     * Beri ruang untuk topbar 64px dan navigasi bagian yang sticky.
     * Lenis membaca nilai ini juga, jadi anchor tetap sejajar di mode
     * smooth scroll maupun scroll native.
     */
    #konten-utama section[id] {
        scroll-margin-top: 8rem;
    }

    /* Penyesuaian minimal saat Lenis aktif. */
    html.lenis,
    html.lenis body {
        height: auto;
    }

    .lenis.lenis-smooth {
        scroll-behavior: auto !important;
    }

    .lenis.lenis-smooth [data-lenis-prevent] {
        overscroll-behavior: contain;
    }

    @media (prefers-reduced-motion: no-preference) {
        /* Header dan blok pertama tiap halaman tampil saat muat. */
        #konten-utama > div > div > :nth-child(-n + 2) {
            animation: uks-masuk 320ms cubic-bezier(0.16, 1, 0.3, 1) backwards;
        }

        #konten-utama > div > div > :nth-child(2) {
            animation-delay: 45ms;
        }

        /* Judul login dan sapaan dashboard muncul per kata. */
        .gerak-kata {
            display: inline-block;
            animation: uks-kata 400ms cubic-bezier(0.16, 1, 0.3, 1) backwards;
            animation-delay: calc(var(--gerak-i, 0) * 40ms + 80ms);
        }

        .gerak-masuk {
            animation: uks-masuk 400ms cubic-bezier(0.16, 1, 0.3, 1) backwards;
        }
    }

    /*
     * Umpan balik hover dan tekan. Hanya untuk pointer presisi supaya layar
     * sentuh tidak tertinggal dalam keadaan hover.
     */
    @media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
        body [data-gerak-angkat] {
            transition-property: transform, border-color, background-color, color, box-shadow;
            transition-duration: 180ms;
            transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
        }

        body [data-gerak-angkat]:hover {
            transform: translate3d(0, -1px, 0);
        }

        body [data-gerak-angkat]:active {
            transform: translate3d(0, 0, 0) scale(0.995);
        }
    }

    /* Penanda bagian aktif di navigasi analitik. */
    nav[aria-label="Bagian analitik"] a[aria-current="location"] {
        background-color: var(--color-muted);
        color: var(--color-foreground);
    }

    @media (prefers-reduced-motion: reduce) {
        #konten-utama > div > div > :nth-child(-n + 2),
        .gerak-kata,
        .gerak-masuk {
            animation: none;
        }

        body [data-gerak-angkat],
        body [data-gerak-angkat]:hover,
        body [data-gerak-angkat]:active {
            transition: none;
            transform: none;
        }
    }
</style>
