<?php

namespace App\Http\Controllers;

use Aws\S3\Exception\S3Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToReadFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /files/{path}: one uploaded image, from wherever uploads are kept.
 *
 * While uploads are on this server, the web server hands them out itself
 * from /storage/... and nothing links here. Once they are in an S3 bucket
 * (UPLOADS_STORAGE=s3, config/filesystems.php), Support\ImageUrl links here
 * instead, and this passes each file from the bucket to the browser. The
 * bucket stays private, and every image stays on FabLab's own address,
 * which the 3D studio and the order screens need: both draw images on a
 * canvas and read the pixels back, and a browser allows that only for an
 * image from the page's own site.
 *
 * Open to anyone, like /storage/...: the landing page shows product photos
 * to visitors. Only images in the upload folders are served. The NOA and PO
 * documents are not images and never come through here; admins open them
 * through Admin\OrderController::document().
 *
 * The route is registered in bootstrap/app.php, outside the web group, so an
 * image starts no session and sets no cookie.
 */
class UploadedFileController extends Controller
{
    /** The folders of the "uploads" disk, one per kind of upload. */
    public const FOLDERS = ['products', 'raw-materials', 'textures', 'profile-photos', 'designs'];

    /** What each allowed file type is sent as. */
    private const TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
    ];

    public function __invoke(string $path): Response
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $folder = explode('/', $path, 2)[0];

        abort_unless(
            isset(self::TYPES[$extension])
                && in_array($folder, self::FOLDERS, true)
                && ! str_contains($path, '..')
                && ! str_contains($path, '\\'),
            404
        );

        try {
            $stream = Storage::disk('uploads')->readStream($path);
        } catch (UnableToReadFile $e) {
            if (! $this->isMissing($e)) {
                // The bucket is down or refused the key: worth knowing about,
                // since every image on the site depends on it.
                Log::warning("Uploads: could not read {$path}: {$e->getMessage()}");

                abort(503);
            }

            $stream = null;
        }

        abort_unless(is_resource($stream), 404);

        return new StreamedResponse(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => self::TYPES[$extension],
            // A design's print keeps its name when the design is saved again,
            // so the browser checks for a newer one. Every other upload gets
            // a new name when it changes, so it can be kept for a week.
            'Cache-Control' => $folder === 'designs' ? 'no-cache' : 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            // An uploaded SVG opened on its own can't run script.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    /** True when the bucket answered that the file isn't there. */
    private function isMissing(UnableToReadFile $e): bool
    {
        $cause = $e->getPrevious();

        return $cause instanceof S3Exception
            && ($cause->getStatusCode() === 404 || $cause->getAwsErrorCode() === 'NoSuchKey');
    }
}
