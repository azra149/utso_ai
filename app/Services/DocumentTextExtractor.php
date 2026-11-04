<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Yüklenen belgeden düz metin çıkarır (PDF ve DOCX).
 */
class DocumentTextExtractor
{
    /** Yapay zekaya en fazla bu kadar karakter gönderilir */
    public const MAX_KARAKTER = 28000;

    public function cikar(string $diskYolu): string
    {
        @ini_set('memory_limit', '512M');

        $tam = Storage::disk('public')->path($diskYolu);
        if (! is_file($tam)) {
            throw new \RuntimeException('Dosya bulunamadı.');
        }

        $uzanti = strtolower(pathinfo($tam, PATHINFO_EXTENSION));
        if ($uzanti === 'pdf') {
            $metin = $this->pdf($tam);
        } elseif ($uzanti === 'docx') {
            $metin = $this->docx($tam);
        } else {
            throw new \RuntimeException('Bu dosya türü okunamıyor. Şimdilik sadece PDF ve DOCX desteklenir.');
        }

        $metin = preg_replace("/[ \t]+/u", ' ', $metin);
        $metin = trim(preg_replace("/\R{3,}/u", "\n\n", $metin));

        if (mb_strlen($metin) < 200) {
            throw new \RuntimeException('Belgeden yeterli metin çıkarılamadı. Taranmış (resim) bir PDF olabilir.');
        }

        return $metin;
    }

    private function pdf(string $yol): string
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new \RuntimeException('PDF kütüphanesi kurulu değil. Terminalde: composer require smalot/pdfparser');
        }

        try {
            return (new \Smalot\PdfParser\Parser())->parseFile($yol)->getText();
        } catch (\Throwable $e) {
            throw new \RuntimeException('PDF okunamadı: ' . $e->getMessage());
        }
    }

    private function docx(string $yol): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($yol) !== true) {
            throw new \RuntimeException('Word dosyası açılamadı.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new \RuntimeException('Word dosyasının içeriği okunamadı.');
        }

        $xml = str_replace(['</w:p>', '<w:tab/>', '</w:tc>'], ["\n", "\t", ' | '], $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}