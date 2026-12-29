<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class FileCompressionService
{
    private const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'webp', 'gif',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip',
    ];

    /**
     * Simpan file unggahan dengan validasi ekstensi aman, kompresi otomatis
     * (gambar via GD + hapus metadata EXIF; PDF via Ghostscript jika tersedia).
     */
    public function storeCompressed(
        UploadedFile $file,
        string $subDir,
        bool $directPublic = false,
        int $maxWidth = 1600,
        int $jpegQuality = 78
    ): string {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            abort(422, 'Format file tidak diizinkan demi keamanan sistem.');
        }

        $cleanSubDir = trim($subDir, '/');
        $uuid = Str::uuid()->toString();

        // Kompres gambar raster (JPG, PNG, WebP) menggunakan PHP GD dan hapus EXIF
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatetruecolor')) {
            $compressed = $this->compressImageToJpeg($file->getRealPath(), $ext, $maxWidth, $jpegQuality);
            if ($compressed !== null) {
                $filename = $uuid.'.jpg';
                return $this->writeBytes($compressed, $cleanSubDir, $filename, $directPublic);
            }
        }

        // Simpan file asli terlebih dahulu (PDF, GIF, dokumen kantor, atau fallback gambar)
        $filename = $uuid.'.'.$ext;
        $url = $this->writeUploadedFile($file, $cleanSubDir, $filename, $directPublic);

        // Jika PDF, coba kompres ukuran via Ghostscript (/ebook) secara aman
        if ($ext === 'pdf') {
            $absPath = $directPublic
                ? public_path($cleanSubDir.'/'.$filename)
                : Storage::disk('public')->path($cleanSubDir.'/'.$filename);
            $this->tryCompressPdfInPlace($absPath);
        }

        return $url;
    }

    private function writeBytes(string $bytes, string $subDir, string $filename, bool $directPublic): string
    {
        if ($directPublic) {
            $dir = public_path($subDir);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            file_put_contents($dir.DIRECTORY_SEPARATOR.$filename, $bytes);

            return '/'.$subDir.'/'.$filename;
        }

        $relativePath = $subDir.'/'.$filename;
        Storage::disk('public')->put($relativePath, $bytes);

        return asset('storage/'.$relativePath);
    }

    private function writeUploadedFile(UploadedFile $file, string $subDir, string $filename, bool $directPublic): string
    {
        if ($directPublic) {
            $dir = public_path($subDir);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file->move($dir, $filename);

            return '/'.$subDir.'/'.$filename;
        }

        $storedPath = $file->storeAs($subDir, $filename, 'public');

        return asset('storage/'.$storedPath);
    }

    private function compressImageToJpeg(string|false $sourcePath, string $ext, int $maxWidth, int $quality): ?string
    {
        if (! $sourcePath || ! is_file($sourcePath)) {
            return null;
        }

        try {
            $src = match ($ext) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($sourcePath),
                'png' => @imagecreatefrompng($sourcePath),
                'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
                default => false,
            };

            if (! $src) {
                return null;
            }

            $origW = imagesx($src);
            $origH = imagesy($src);
            if ($origW <= 0 || $origH <= 0) {
                imagedestroy($src);

                return null;
            }

            $targetW = $origW > $maxWidth ? $maxWidth : $origW;
            $targetH = (int) round($origH * ($targetW / $origW));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

            ob_start();
            imagejpeg($canvas, null, $quality);
            $bytes = ob_get_clean();

            imagedestroy($canvas);
            imagedestroy($src);

            return is_string($bytes) && strlen($bytes) > 0 ? $bytes : null;
        } catch (Throwable $e) {
            Log::warning('Image compression skipped, using original file', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function tryCompressPdfInPlace(string $pdfPath): void
    {
        if (! is_file($pdfPath) || ! function_exists('exec')) {
            return;
        }

        try {
            $gs = trim((string) @shell_exec('which gs 2>/dev/null'));
            if ($gs === '') {
                return;
            }

            $tmpOut = $pdfPath.'.compressed.pdf';
            $cmd = escapeshellcmd($gs)
                .' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook'
                .' -dNOPAUSE -dQUIET -dBATCH'
                .' -sOutputFile='.escapeshellarg($tmpOut)
                .' '.escapeshellarg($pdfPath);

            @exec($cmd, $output, $exitCode);

            if ($exitCode === 0 && is_file($tmpOut)) {
                $newSize = filesize($tmpOut);
                $oldSize = filesize($pdfPath);
                if ($newSize > 100 && $newSize < $oldSize) {
                    @rename($tmpOut, $pdfPath);
                } else {
                    @unlink($tmpOut);
                }
            } else {
                @unlink($tmpOut);
            }
        } catch (Throwable $e) {
            Log::warning('PDF compression skipped', ['error' => $e->getMessage()]);
        }
    }
}
