<?php
declare(strict_types=1);

/**
 * Pembaca berkas .xlsx sederhana, tanpa Composer.
 *
 * Memakai ekstensi bawaan PHP: ZipArchive + DOMDocument.
 * Mendukung: banyak sheet, shared strings, inline strings, angka.
 * Tidak mendukung: tanggal bergaya serial Excel yang perlu dikonversi
 * (impor siswa tidak memakainya), dan sheet tersembunyi khusus.
 */
final class Xlsx
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_PKG  = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /**
     * Membaca seluruh sheet dari sebuah berkas .xlsx.
     *
     * @return array<string, list<array<string, string>>> nama sheet => daftar baris (kolom => nilai)
     */
    public static function readSheets(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException("Berkas tidak ditemukan: {$path}");
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Tidak bisa membuka berkas .xlsx: {$path}");
        }

        try {
            $shared = self::readSharedStrings($zip);

            $sheets = [];
            foreach (self::sheetFiles($zip) as $name => $file) {
                $xml = $zip->getFromName($file);
                if ($xml === false) {
                    continue;
                }
                $sheets[$name] = self::readSheet($xml, $shared);
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $xp = self::xpath(self::dom($xml));

        $out = [];
        foreach ($xp->query('//m:si') as $si) {
            $text = '';
            foreach ($xp->query('.//m:t', $si) as $t) {
                $text .= $t->textContent;
            }
            $out[] = $text;
        }

        return $out;
    }

    /**
     * Memetakan nama sheet ke lokasinya di dalam arsip.
     *
     * @return array<string, string>
     */
    private static function sheetFiles(ZipArchive $zip): array
    {
        $wbXml  = $zip->getFromName('xl/workbook.xml');
        $relXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbXml === false || $relXml === false) {
            return [];
        }

        $rels = [];
        foreach (self::dom($relXml)->getElementsByTagNameNS(self::NS_PKG, 'Relationship') as $rel) {
            $rels[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
        }

        $xp = self::xpath(self::dom($wbXml));

        $out = [];
        foreach ($xp->query('//m:sheets/m:sheet') as $sheet) {
            $rid    = $sheet->getAttributeNS(self::NS_REL, 'id');
            $target = $rels[$rid] ?? null;

            if ($target === null || $target === '') {
                continue;
            }

            $target = str_replace('\\', '/', $target);
            $path   = str_starts_with($target, '/')
                ? ltrim($target, '/')
                : 'xl/' . ltrim($target, '/');

            $out[$sheet->getAttribute('name')] = $path;
        }

        return $out;
    }

    /**
     * @param list<string> $shared
     * @return list<array<string, string>>
     */
    private static function readSheet(string $xml, array $shared): array
    {
        $xp   = self::xpath(self::dom($xml));
        $rows = [];

        foreach ($xp->query('//m:sheetData/m:row') as $row) {
            $cells = [];

            foreach ($xp->query('m:c', $row) as $c) {
                $ref = $c->getAttribute('r');
                $col = preg_replace('/[^A-Z]/', '', $ref) ?? '';

                if ($col === '') {
                    continue;
                }

                $type  = $c->getAttribute('t');
                $value = '';

                if ($type === 's') {
                    $v     = $xp->query('m:v', $c)->item(0);
                    $value = $v !== null ? ($shared[(int) $v->textContent] ?? '') : '';
                } elseif ($type === 'inlineStr') {
                    foreach ($xp->query('.//m:t', $c) as $t) {
                        $value .= $t->textContent;
                    }
                } else {
                    $v     = $xp->query('m:v', $c)->item(0);
                    $value = $v !== null ? $v->textContent : '';
                }

                $cells[$col] = trim($value);
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    private static function dom(string $xml): DOMDocument
    {
        $doc = new DOMDocument();
        $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $doc;
    }

    private static function xpath(DOMDocument $doc): DOMXPath
    {
        $xp = new DOMXPath($doc);
        $xp->registerNamespace('m', self::NS_MAIN);

        return $xp;
    }
}
