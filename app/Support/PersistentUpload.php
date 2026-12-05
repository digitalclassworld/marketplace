<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class PersistentUpload
{
    /**
     * Save an uploaded file to persistent storage (storage/app/public/uploads)
     * and mirror it to public/uploads so it survives container rebuilds.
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

        $file->move($storageDir, $filename);
        @copy($storageDir . DIRECTORY_SEPARATOR . $filename, $publicDir . DIRECTORY_SEPARATOR . $filename);

        return 'uploads/' . $folder . '/' . $filename;
    }

    /**
     * Check whether a relative upload path exists in public/ or persistent storage.
     */
    public static function exists(string $relativePath): bool
    {
        $clean = ltrim($relativePath, '/\\');
        if (is_file(public_path($clean))) {
            return true;
        }
        if (is_file(storage_path('app/public/' . $clean))) {
            return true;
        }
        return false;
    }
}
