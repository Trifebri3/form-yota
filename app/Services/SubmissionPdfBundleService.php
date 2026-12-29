<?php

namespace App\Services;

use App\Models\Submission;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use Throwable;

class SubmissionPdfBundleService
{
    /**
     * Merge form answers + uploaded images (compressed) + uploaded PDF files
     * into ONE single compressed PDF bundle per submission.
     */
    public function generateBundle(Submission $submission): string
    {
        $submission->loadMissing(['form.latestVersion', 'currentStage', 'responses.stage', 'reviews']);

        $bundleDir = storage_path('app/public/form-bundles');
        if (! File::isDirectory($bundleDir)) {
            File::makeDirectory($bundleDir, 0755, true);
        }

        $finalPath = $bundleDir.'/'.$submission->submission_code.'-lengkap.pdf';
        $allAnswers = $submission->responses->pluck('answers_json')->collapse()->all();

        $embeddedImages = [];
        $pdfAttachments = [];

        foreach ($allAnswers as $key => $val) {
            if (! is_string($val) || trim($val) === '') {
                continue;
            }
            $localPath = $this->resolveLocalStoragePath($val);
            if (! $localPath || ! File::exists($localPath)) {
                continue;
            }

            $ext = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $dataUri = $this->compressImageToDataUri($localPath);
                if ($dataUri) {
                    $embeddedImages[] = [
                        'label' => ucwords(str_replace('_', ' ', (string) $key)),
                        'data_uri' => $dataUri,
                    ];
                }
            } elseif ($ext === 'pdf') {
                $pdfAttachments[] = [
                    'label' => ucwords(str_replace('_', ' ', (string) $key)),
                    'path' => $localPath,
                ];
            }
        }

        // 1. Render Cover & Answers + Embedded Compressed Images to PDF via Dompdf
        $html = view('pdf.submission-bundle', [
            'submission' => $submission,
            'form' => $submission->form,
            'responses' => $submission->responses,
            'embeddedImages' => $embeddedImages,
            'pdfAttachments' => $pdfAttachments,
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $summaryPdfPath = tempnam(sys_get_temp_dir(), 'siyota_sum_').'.pdf';
        file_put_contents($summaryPdfPath, $dompdf->output());

        // 2. Merge Summary PDF + All Uploaded PDF Attachments via FPDI
        $mergedPath = tempnam(sys_get_temp_dir(), 'siyota_mrg_').'.pdf';
        try {
            $fpdi = new Fpdi();
            $fpdi->SetCompression(true);

            $filesToMerge = array_merge(
                [$summaryPdfPath],
                array_map(fn ($a) => $a['path'], $pdfAttachments)
            );

            foreach ($filesToMerge as $pdfFile) {
                if (! File::exists($pdfFile)) {
                    continue;
                }
                try {
                    $pageCount = $fpdi->setSourceFile($pdfFile);
                    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                        $tplId = $fpdi->importPage($pageNo);
                        $size = $fpdi->getTemplateSize($tplId);
                        $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';
                        $fpdi->AddPage($orientation, [$size['width'], $size['height']]);
                        $fpdi->useTemplate($tplId);
                    }
                } catch (Throwable) {
                    // Skip encrypted or unsupported PDF version gracefully
                }
            }

            $fpdi->Output('F', $mergedPath);
        } catch (Throwable) {
            copy($summaryPdfPath, $mergedPath);
        }

        // 3. Compress final merged PDF with Ghostscript if available on server (150dpi /ebook)
        $compressed = false;
        if (function_exists('exec')) {
            $gsCheck = @exec('which gs 2>/dev/null');
            if (! empty($gsCheck)) {
                $cmd = sprintf(
                    'gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH -sOutputFile=%s %s 2>/dev/null',
                    escapeshellarg($finalPath),
                    escapeshellarg($mergedPath)
                );
                @exec($cmd, $out, $ret);
                if ($ret === 0 && File::exists($finalPath) && filesize($finalPath) > 500) {
                    $compressed = true;
                }
            }
        }

        if (! $compressed) {
            copy($mergedPath, $finalPath);
        }

        @chmod($finalPath, 0644);
        @unlink($summaryPdfPath);
        @unlink($mergedPath);

        return $finalPath;
    }

    private function resolveLocalStoragePath(string $value): ?string
    {
        $path = parse_url($value, PHP_URL_PATH) ?: $value;
        if (Str::contains($path, '/storage/')) {
            $rel = ltrim(Str::after($path, '/storage/'), '/');

            return storage_path('app/public/'.$rel);
        }

        return null;
    }

    private function compressImageToDataUri(string $path): ?string
    {
        try {
            $raw = file_get_contents($path);
            if (! $raw) {
                return null;
            }
            $img = @imagecreatefromstring($raw);
            if (! $img) {
                return null;
            }
            $w = imagesx($img);
            $h = imagesy($img);
            $max = 960;
            if ($w > $max || $h > $max) {
                $ratio = min($max / $w, $max / $h);
                $nw = max(1, (int) round($w * $ratio));
                $nh = max(1, (int) round($h * $ratio));
                $dst = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($img);
                $img = $dst;
            }
            ob_start();
            imagejpeg($img, null, 65);
            $jpeg = ob_get_clean();
            imagedestroy($img);

            return $jpeg ? 'data:image/jpeg;base64,'.base64_encode($jpeg) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
