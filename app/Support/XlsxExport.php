<?php

namespace App\Support;

use RuntimeException;
use XMLWriter;
use ZipArchive;

class XlsxExport
{
    public static function create(string $sheetName, array $headings, iterable $rows): string
    {
        $file = tempnam(sys_get_temp_dir(), 'pmb-xlsx-');
        if ($file === false) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel sementara.');
        }

        try {
            $sheet = new XMLWriter();
            $sheet->openMemory();
            $sheet->startDocument('1.0', 'UTF-8');
            $sheet->startElementNS(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheet->startElement('sheetData');
            self::writeRow($sheet, $headings);
            foreach ($rows as $row) {
                self::writeRow($sheet, $row);
            }
            $sheet->endElement();
            $sheet->endElement();
            $sheet->endDocument();

            $title = htmlspecialchars($sheetName, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $files = [
                '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
                '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $title . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
                'xl/worksheets/sheet1.xml' => $sheet->outputMemory(),
            ];

            $zip = new ZipArchive();
            if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Tidak dapat membuka berkas Excel sementara.');
            }

            foreach ($files as $name => $contents) {
                if (!$zip->addFromString($name, $contents)) {
                    $zip->close();
                    throw new RuntimeException('Tidak dapat menulis berkas Excel.');
                }
            }

            if (!$zip->close()) {
                throw new RuntimeException('Tidak dapat menyimpan berkas Excel.');
            }
        } catch (\Throwable $exception) {
            unlink($file);
            throw $exception;
        }

        return $file;
    }

    private static function writeRow(XMLWriter $sheet, array $values): void
    {
        $sheet->startElement('row');
        foreach ($values as $value) {
            $sheet->startElement('c');
            $sheet->writeAttribute('t', 'inlineStr');
            $sheet->startElement('is');
            $sheet->startElement('t');
            $sheet->writeAttribute('xml:space', 'preserve');
            $sheet->text(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '');
            $sheet->endElement();
            $sheet->endElement();
            $sheet->endElement();
        }
        $sheet->endElement();
    }
}
