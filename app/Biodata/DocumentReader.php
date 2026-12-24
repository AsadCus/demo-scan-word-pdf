<?php

namespace App\Biodata;

use DOMDocument;
use DOMElement;
use DOMNode;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Smalot\PdfParser\XObject\Image;
use Throwable;
use ZipArchive;

/**
 * Turns a Word, Excel or PDF file into plain text. Table cells are separated by "|" and
 * tick boxes become ☐ or ☒, in the place where they stand in the document.
 */
class DocumentReader
{
    private const MAX_UNZIPPED = 60 * 1024 * 1024;

    private const WORD = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function read(string $path, string $extension): Document
    {
        try {
            $document = match ($extension) {
                'docx' => $this->word($path),
                'xlsx' => $this->sheet($path, 'Xlsx'),
                'csv', 'txt' => $this->sheet($path, 'Csv'),
                'pdf' => $this->pdf($path),
                default => throw new UnreadableDocument('This file type is not supported.'),
            };
        } catch (UnreadableDocument $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new UnreadableDocument('This file could not be opened. It may be damaged or protected with a password.');
        }

        if (mb_strlen(trim($document->text)) < 30) {
            throw new UnreadableDocument($extension === 'pdf'
                ? 'This PDF is a scan without text. Turn on JavaScript so that your browser can read it.'
                : 'There is no text in this file.');
        }

        return $document;
    }

    private function word(string $path): Document
    {
        $zip = $this->openZip($path);
        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            throw new UnreadableDocument('This is not a Word document.');
        }

        $photo = null;
        for ($i = 0; $i < $zip->numFiles && $photo === null; $i++) {
            if (preg_match('~^word/media/.+\.(jpe?g|png|bmp|gif)$~i', $zip->getNameIndex($i))) {
                $photo = $zip->getFromIndex($i) ?: null;
            }
        }
        $zip->close();

        $dom = new DOMDocument;
        $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        $text = '';
        $this->walk($dom->documentElement, $text);

        return new Document($text, 'word', $photo);
    }

    private function walk(DOMNode $node, string &$text): void
    {
        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            switch ($child->localName) {
                case 't':
                    $text .= $child->textContent;
                    break;
                case 'tab':
                    $text .= $child->parentNode->localName === 'r' ? ' ' : '';
                    break;
                case 'br':
                    $text .= "\n";
                    break;
                case 'sym':
                    $text .= mb_chr(hexdec($child->getAttributeNS(self::WORD, 'char')) ?: 32);
                    break;
                case 'checkBox':
                    $text .= $this->isTicked($child) ? '☒' : '☐';
                    break;
                case 'Fallback': // A second copy of the same text box, for old versions of Word.
                case 'del':
                case 'instrText':
                    break;
                default:
                    $this->walk($child, $text);
                    $text .= match ($child->localName) {
                        'tc' => ' | ',
                        'p' => $this->isInTable($child) ? ' ' : "\n",
                        'tr' => "\n",
                        default => '',
                    };
            }
        }
    }

    private function isTicked(DOMElement $checkBox): bool
    {
        // `checked` wins over `default`; without a value it means yes.
        foreach (['checked', 'default'] as $name) {
            $found = $checkBox->getElementsByTagNameNS(self::WORD, $name)->item(0);
            if ($found) {
                return ! in_array($found->getAttributeNS(self::WORD, 'val'), ['0', 'false', 'off'], true);
            }
        }

        return false;
    }

    private function isInTable(DOMElement $paragraph): bool
    {
        // Only short cells stay on one line; a form laid out as one big cell keeps its lines.
        return $paragraph->parentNode->localName === 'tc'
            && $paragraph->parentNode->getElementsByTagNameNS(self::WORD, 'p')->length < 3;
    }

    private function sheet(string $path, string $type): Document
    {
        if ($type === 'Xlsx') {
            $this->openZip($path)->close();
        }

        $reader = IOFactory::createReader($type);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new FirstCells);
        $rows = $reader->load($path)->getActiveSheet()->toArray(null, false, true);

        $lines = array_map(
            fn (array $row) => implode(' ', array_filter(array_map(fn ($cell) => trim((string) $cell), $row), fn ($cell) => $cell !== '')),
            $rows,
        );

        return new Document(implode("\n", array_filter($lines)), 'sheet');
    }

    private function pdf(string $path): Document
    {
        $config = new Config;
        $config->setDecodeMemoryLimit(self::MAX_UNZIPPED);
        $pdf = (new Parser([], $config))->parseFile($path);

        $photo = null;
        foreach ($pdf->getObjectsByType('XObject', 'Image') as $image) {
            // JPEG pictures are stored as they are; other kinds would need decoding.
            if ($image instanceof Image && str_starts_with((string) $image->getContent(), "\xFF\xD8\xFF")) {
                $photo = $image->getContent();
                break;
            }
        }

        return new Document($pdf->getText(), 'pdf', $photo);
    }

    /** A small archive can unpack to gigabytes, so look at the sizes before reading anything. */
    private function openZip(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new UnreadableDocument('This file could not be opened. It may be damaged or protected with a password.');
        }

        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        if ($size > self::MAX_UNZIPPED) {
            throw new UnreadableDocument('This file is too large when unpacked.');
        }

        return $zip;
    }
}
