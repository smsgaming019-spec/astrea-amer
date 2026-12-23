<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * A plain one-sheet Excel file. Every cell is written as text, so phone numbers keep their "+" and leading
 * zeros, Arabic opens correctly, and a name that looks like a formula is never run.
 */
class Xlsx
{
    /** @param iterable<array<int, string|int|null>> $rows the first row is the heading */
    public static function make(iterable $rows, string $sheet, bool $rtl = false): string
    {
        $esc = fn ($v) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $data = '';
        $r = 0;
        foreach ($rows as $row) {
            $r++;
            $data .= '<row r="'.$r.'">';
            foreach (array_values($row) as $c => $v) {
                $data .= '<c r="'.chr(65 + $c).$r.'" t="inlineStr"'.($r === 1 ? ' s="1"' : '').'><is><t xml:space="preserve">'.$esc($v).'</t></is></c>';
            }
            $data .= '</row>';
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';

        $files = [
            '[Content_Types].xml' => $head.'<Types xmlns="'.$pkg.'/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$type.'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$type.'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="'.$type.'styles+xml"/></Types>',
            '_rels/.rels' => $head.'<Relationships xmlns="'.$pkg.'/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $head.'<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.$esc(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $sheet), 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $head.'<Relationships xmlns="'.$pkg.'/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $head.'<styleSheet xmlns="'.$main.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf xfId="0"/><xf xfId="0" fontId="1" applyFont="1"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => $head.'<worksheet xmlns="'.$main.'"><sheetViews><sheetView workbookViewId="0"'.($rtl ? ' rightToLeft="1"' : '').'><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="8" width="22" customWidth="1"/></cols><sheetData>'.$data.'</sheetData></worksheet>',
        ];

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the Excel file.');
        }
        foreach ($files as $name => $xml) {
            $zip->addFromString($name, $xml);
        }
        $zip->close();
        $bytes = file_get_contents($path);
        unlink($path);

        return $bytes;
    }
}
