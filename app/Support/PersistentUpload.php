<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
        $publicDir = public_path('uploads/' . $folder);

        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0777, true);
        }

        $relativePath = 'uploads/' . $folder . '/' . $filename;
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';

        $file->move($storageDir, $filename);
        $savedFile = $storageDir . DIRECTORY_SEPARATOR . $filename;
        @copy($savedFile, $publicDir . DIRECTORY_SEPARATOR . $filename);

        self::ensureTable();
        self::persistToDatabase($relativePath, $savedFile, $mimeType);

        return $relativePath;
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
                    'mime_type'  => $mimeType,
                    'size'       => $size,
                    'data'       => base64_encode($raw),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        } catch (\Throwable $e) {
            // Do not fail upload if DB fallback write fails
        }
    }
}
