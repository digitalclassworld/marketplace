<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PersistentUpload
{
    /**
     * Save an uploaded file to persistent storage (storage/app/public/uploads),
     * mirror it to public/uploads, and persist a DB copy so it survives container rebuilds.
     */
    public static function save(UploadedFile $file, string $folder, string $filename): string
    {
        $folder = trim($folder, '/\\');
        $storageDir = storage_path('app/public/uploads/' . $folder);

        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }

        $relativePath = 'uploads/' . $folder . '/' . $filename;
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';

        $file->move($storageDir, $filename);
        $savedFile = $storageDir . DIRECTORY_SEPARATOR . $filename;
        @chmod($savedFile, 0644);

        if ($folder === 'avatars') {
            self::optimizeAvatarIfLarge($savedFile, $mimeType);
        }

        return self::syncFileAndPersist($relativePath, $savedFile, $mimeType);
    }

    /**
     * Save raw binary content (e.g. compressed client upload fallback) to persistent storage and DB.
     */
    public static function saveBinary(string $binary, string $folder, string $filename, string $mimeType = 'image/jpeg'): string
    {
        $folder = trim($folder, '/\\');
        $storageDir = storage_path('app/public/uploads/' . $folder);

        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }

        $relativePath = 'uploads/' . $folder . '/' . $filename;
        $savedFile = $storageDir . DIRECTORY_SEPARATOR . $filename;

        @file_put_contents($savedFile, $binary);
        @chmod($savedFile, 0644);

        if ($folder === 'avatars') {
            self::optimizeAvatarIfLarge($savedFile, $mimeType);
        }

        return self::syncFileAndPersist($relativePath, $savedFile, $mimeType);
    }

    /**
     * Decode a base64 image data URI and persist it cleanly.
     */
    public static function saveDataUrl(?string $dataUrl, string $folder = 'avatars', string $prefix = 'avatar'): ?string
    {
        $raw = trim((string) ($dataUrl ?? ''));
        if ($raw === '' || !preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,(.+)$/is', $raw, $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $mimeType = 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
        $binary = base64_decode(str_replace(' ', '+', $matches[2]), true);

        if ($binary === false || $binary === '' || strlen($binary) > 8 * 1024 * 1024) {
            return null;
        }

        $filename = $prefix . '_' . time() . '_' . Str::random(8) . '.' . $ext;

        return self::saveBinary($binary, $folder, $filename, $mimeType);
    }

    protected static function syncFileAndPersist(string $relativePath, string $savedFile, string $mimeType): string
    {
        $publicFile = public_path($relativePath);
        $publicDir = dirname($publicFile);
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0777, true);
        }
        @copy($savedFile, $publicFile);
        @chmod($publicFile, 0644);

        self::ensureTable();
        self::persistToDatabase($relativePath, $savedFile, $mimeType);

        return $relativePath;
    }

    protected static function optimizeAvatarIfLarge(string $filePath, string &$mimeType): void
    {
        clearstatcache(true, $filePath);
        $size = @filesize($filePath) ?: 0;
        if ($size <= 800 * 1024 || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return;
        }

        $raw = @file_get_contents($filePath);
        if ($raw === false) {
            return;
        }

        $img = @imagecreatefromstring($raw);
        if (!$img) {
            return;
        }

        $origW = imagesx($img);
        $origH = imagesy($img);
        $maxDim = 900;
        $targetW = $origW;
        $targetH = $origH;

        if ($origW > $maxDim || $origH > $maxDim) {
            $scale = min($maxDim / max(1, $origW), $maxDim / max(1, $origH));
            $targetW = max(1, (int) round($origW * $scale));
            $targetH = max(1, (int) round($origH * $scale));
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $img, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        @imagejpeg($canvas, $filePath, 85);
        imagedestroy($canvas);
        imagedestroy($img);
        clearstatcache(true, $filePath);
        $mimeType = 'image/jpeg';
    }

    /**
     * Ensure the uploaded_assets table exists if migrations have not run on this environment yet.
     */
    public static function ensureTable(): void
    {
        try {
            if (Schema::hasTable('uploaded_assets')) {
                return;
            }
            Schema::create('uploaded_assets', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('path')->unique();
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->longText('data');
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    /**
     * Check whether a relative upload path exists on disk or in the database asset store.
     */
    public static function exists(string $relativePath): bool
    {
        $clean = ltrim($relativePath, '/\\');
        if ($clean === '') {
            return false;
        }
        if (is_file(public_path($clean)) || is_file(storage_path('app/public/' . $clean))) {
            return true;
        }

        try {
            if (Schema::hasTable('uploaded_assets')) {
                return DB::table('uploaded_assets')->where('path', $clean)->exists();
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    /**
     * Restore a missing file from the database asset store back to disk and return its binary & mime type.
     *
     * @return array{binary: string, mime_type: string}|null
     */
    public static function findAsset(string $relativePath): ?array
    {
        $clean = ltrim($relativePath, '/\\');
        try {
            if (!Schema::hasTable('uploaded_assets')) {
                return null;
            }
            $row = DB::table('uploaded_assets')->where('path', $clean)->first();
            if (!$row || empty($row->data)) {
                return null;
            }
            $binary = base64_decode($row->data, true);
            if ($binary === false) {
                return null;
            }

            foreach ([public_path($clean), storage_path('app/public/' . $clean)] as $target) {
                $dir = dirname($target);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                @file_put_contents($target, $binary);
                @chmod($target, 0644);
            }

            return [
                'binary'    => $binary,
                'mime_type' => $row->mime_type ?: 'application/octet-stream',
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected static function persistToDatabase(string $relativePath, string $fullPath, string $mimeType): void
    {
        try {
            clearstatcache(true, $fullPath);
            if (!is_file($fullPath) || !Schema::hasTable('uploaded_assets')) {
                return;
            }
            $size = @filesize($fullPath) ?: 0;
            // Keep DB asset store bounded to 10 MB per file
            if ($size <= 0 || $size > 10 * 1024 * 1024) {
                return;
            }
            $raw = @file_get_contents($fullPath);
            if ($raw === false) {
                return;
            }

            $now = now();
            DB::table('uploaded_assets')->updateOrInsert(
                ['path' => $relativePath],
                [
                    'mime_type'  => Str::limit($mimeType, 120, ''),
                    'size'       => $size,
                    'data'       => base64_encode($raw),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('PersistentUpload DB write failed for ' . $relativePath . ': ' . $e->getMessage());
        }
    }
}
