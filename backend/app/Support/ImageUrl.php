<?php

namespace App\Support;

/**
 * Turns whatever is in an image column into something a browser can load.
 *
 * Columns hold a path on the "uploads" disk, such as products/abc.jpg.
 * Rows written before images moved out of the database still hold a base64
 * data URI, and those pass straight through, so old and new data render
 * side by side.
 *
 * Where the path points depends on where uploads are kept
 * (UPLOADS_STORAGE, config/filesystems.php): /storage/... while they are on
 * this server, served by the web server from public/storage, or /files/...
 * while they are in an S3 bucket, passed through by UploadedFileController.
 */
class ImageUrl
{
    public static function for(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (str_starts_with($value, 'data:')
            || str_starts_with($value, 'http://')
            || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset(ltrim(self::path($value), '/'));
    }

    /**
     * The root-relative address of a stored upload, e.g. /storage/products/abc.jpg.
     * Root-relative keeps it on the page's own host, which a canvas that reads
     * the image back needs (see CustomDesign::getPrintImageUrlAttribute).
     */
    public static function path(string $stored): string
    {
        $prefix = config('filesystems.uploads_storage') === 's3' ? 'files' : 'storage';

        return '/' . $prefix . '/' . ltrim($stored, '/');
    }
}
