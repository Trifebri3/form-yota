<?php

namespace App\Services;

use App\Models\Form;
use ZipArchive;

class ExcelExportService
{
    /**
     * Build a native OpenXML .xlsx file for Microsoft Excel & Google Sheets.
     *
     * @return string Absolute path to temporary .xlsx file
     */
    public function buildFormWorkbook(Form $form): string
    {
        $submissions = $form->submissions()->withTrashed()->with(['currentStage', 'responses'])->get();
        $fields = collect($form->latestVersion?->fields_json ?? [])
            ->filter(fn ($f) => ($f['type'] ?? '') !== 'section')
            ->values();

        $headers = [
            'No',
            'Submission ID',
            'Nama Lengkap',
            'Email',
            'Tahap Saat Ini',
            'Status',
            'Waktu Submit',
            'Link Tracking',
            'Link PDF Lengkap',
        ];

        $fieldKeys = [];
        foreach ($fields as $f) {
            $headers[] = (string) ($f['label'] ?? $f['key']);
            $fieldKeys[] = (string) $f['key'];
        }

        $rows = [$headers];
        $no = 1;
        foreach ($submissions as $sub) {
            $answers = $sub->responses->pluck('answers_json')->collapse()->all();
            $row = [
                (string) $no++,
                (string) $sub->submission_code,
                (string) $sub->submitter_name,
                (string) $sub->submitter_email,
                (string) ($sub->currentStage?->name ?? '-'),
                (string) $sub->status,
                (string) ($sub->submitted_at?->format('Y-m-d H:i:s') ?? '-'),
                route('form.track.show', ['submissionCode' => $sub->submission_code, 'token' => $sub->access_token]),
                route('form.submissions.pdf', ['submission' => $sub->id]),
            ];

            foreach ($fieldKeys as $fk) {
                $val = $answers[$fk] ?? '';
                if (is_bool($val)) {
                    $val = $val ? 'Ya' : 'Tidak';
                } elseif (is_array($val)) {
                    $val = implode(', ', $val);
                }
                $row[] = (string) $val;
            }
            $rows[] = $row;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'siyota_xlsx_').'.xlsx';
        $zip = new ZipArchive();
        $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Submissions" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF144D29"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>');

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rIdx => $cols) {
            $rowNum = $rIdx + 1;
            $style = $rIdx === 0 ? ' s="1"' : '';
            $sheetXml .= "<row r=\"{$rowNum}\">";
            foreach ($cols as $cIdx => $val) {
                $colRef = $this->colLetter($cIdx).$rowNum;
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetXml .= "<c r=\"{$colRef}\" t=\"inlineStr\"{$style}><is><t>{$escaped}</t></is></c>";
            }
            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tmpPath;
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $i = $index;
        while ($i >= 0) {
            $letter = chr(($i % 26) + 65).$letter;
            $i = intdiv($i, 26) - 1;
        }

        return $letter;
    }
}
