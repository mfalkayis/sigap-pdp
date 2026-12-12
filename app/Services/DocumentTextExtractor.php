<?php

namespace App\Services;

use DOMDocument;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use ZipArchive;

class DocumentTextExtractor
{
    public const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    public function isImageExtension(string $extension): bool
    {
        return in_array(strtolower($extension), self::IMAGE_EXTENSIONS, true);
    }

    /**
     * Mengekstrak teks dari file PDF berbasis teks menggunakan smalot/pdfparser (maks. buffer 1MB).
     */
    public function extractFromPdf(string $realPath, string $fileName, int $maxBytes = 1048576): string
    {
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($realPath);
            $text = trim($pdf->getText());

            if ($text === '') {
                return "[PDF Document: {$fileName} archived securely. No selectable text found (possibly a scanned image PDF).]";
            }

            if (strlen($text) > $maxBytes) {
                $text = substr($text, 0, $maxBytes) . "\n\n[Content truncated at 1MB for server memory safety. Complete PDF archived on disk.]";
            }

            return $text;
        } catch (\Throwable $e) {
            Log::warning("PDF text extraction failed for {$fileName}: {$e->getMessage()}");

            return "[PDF Document: {$fileName} archived securely. Automatic text extraction was unavailable for this PDF structure.]";
        }
    }

    /**
     * Mengekstrak teks paragraf dari file Microsoft Word (.docx) menggunakan ZipArchive & DOMDocument bawaan PHP.
     */
    public function extractFromDocx(string $realPath, string $fileName, int $maxBytes = 1048576): string
    {
        $zip = new ZipArchive();
        if ($zip->open($realPath) !== true) {
            return "[DOCX Document: {$fileName} archived securely. Could not open document archive.]";
        }

        try {
            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();

            if ($xmlContent === false) {
                return "[DOCX Document: {$fileName} archived securely. No readable body XML found.]";
            }

            $dom = new DOMDocument();
            // Nonaktifkan external entity loading (mitigasi XXE OWASP)
            $previous = libxml_use_internal_errors(true);
            $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            $paragraphs = [];
            foreach ($dom->getElementsByTagName('p') as $p) {
                $line = trim($p->textContent);
                if ($line !== '') {
                    $paragraphs[] = $line;
                }
            }

            $text = trim(implode("\n", $paragraphs));
            if ($text === '') {
                return "[DOCX Document: {$fileName} archived securely. No text content found.]";
            }

            if (strlen($text) > $maxBytes) {
                $text = substr($text, 0, $maxBytes) . "\n\n[Content truncated at 1MB for server memory safety. Complete DOCX archived on disk.]";
            }

            return $text;
        } catch (\Throwable $e) {
            $zip->close();
            Log::warning("DOCX text extraction failed for {$fileName}: {$e->getMessage()}");

            return "[DOCX Document: {$fileName} archived securely. Automatic text extraction encountered an error.]";
        }
    }
}
