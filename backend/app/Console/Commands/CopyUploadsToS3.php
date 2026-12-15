<?php

namespace App\Console\Commands;

use App\Http\Controllers\UploadedFileController;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Copies the uploads kept on this server into the S3 bucket, for the move to
 * UPLOADS_STORAGE=s3 (docs/DockerDeployment.md §12.5).
 *
 * The photos, textures and design prints in storage/app/public go to the
 * bucket's public/ folder, and the NOA and PO documents in
 * storage/app/private/orders to its private/ folder, each under the same
 * name. The database stores those names, so nothing in it changes. A file
 * already in the bucket at the same size is skipped, so the command can run
 * again: once before the switch, and once right after it to catch anything
 * uploaded in between. Nothing on this server is deleted.
 *
 * It reads the AWS_* settings whatever UPLOADS_STORAGE says, through the
 * s3-uploads and s3-documents disks.
 *
 *   php artisan uploads:copy-to-s3 --dry-run   (lists what would be copied)
 *   ./fablab.sh artisan uploads:copy-to-s3     (on the Docker server)
 */
class CopyUploadsToS3 extends Command
{
    protected $signature = 'uploads:copy-to-s3 {--dry-run : List what would be copied without copying anything}';

    protected $description = 'Copy the uploads kept on this server into the S3 bucket (UPLOADS_STORAGE=s3)';

    public function handle(): int
    {
        if (blank(config('filesystems.disks.s3-uploads.bucket'))) {
            $this->error('AWS_BUCKET is not set. Fill in the AWS_* settings first, then restart.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $totals = ['copied' => 0, 'skipped' => 0, 'failed' => 0, 'bytes' => 0];

        $sets = [
            'Uploads' => ['public', 's3-uploads', UploadedFileController::FOLDERS],
            'Order documents' => ['local', 's3-documents', ['orders']],
        ];

        foreach ($sets as $label => [$from, $to, $folders]) {
            $source = Storage::disk($from);
            $target = Storage::disk($to);
            $this->info("{$label}: {$source->path('')} -> bucket " . config("filesystems.disks.{$to}.bucket") . '/' . config("filesystems.disks.{$to}.root") . '/');

            foreach ($folders as $folder) {
                foreach ($source->allFiles($folder) as $path) {
                    if (str_starts_with(basename($path), '.')) {
                        continue;
                    }

                    $size = $source->size($path);

                    if ($this->sizeIn($target, $path) === $size) {
                        $totals['skipped']++;

                        continue;
                    }

                    if ($dryRun) {
                        $this->line("  would copy {$path}");
                        $totals['copied']++;
                        $totals['bytes'] += $size;

                        continue;
                    }

                    try {
                        $stream = $source->readStream($path);
                        if (! is_resource($stream)) {
                            throw new \RuntimeException('it could not be opened on this server');
                        }

                        $written = $target->writeStream($path, $stream);
                        fclose($stream);

                        if ($written === false) {
                            throw new \RuntimeException('the bucket did not accept it');
                        }

                        $this->line("  copied {$path}");
                        $totals['copied']++;
                        $totals['bytes'] += $size;
                    } catch (\Throwable $e) {
                        $this->error("  FAILED {$path}: {$e->getMessage()}");
                        $totals['failed']++;
                    }
                }
            }
        }

        $this->newLine();
        $this->info(sprintf(
            '%s %d file(s), %s. %d already in the bucket. %d failed.',
            $dryRun ? 'Would copy' : 'Copied',
            $totals['copied'],
            $this->megabytes($totals['bytes']),
            $totals['skipped'],
            $totals['failed']
        ));

        if ($totals['failed'] > 0) {
            $this->warn('Run it again to retry the ones that failed.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** The file's size in the bucket, or null when it isn't there (or can't be read). */
    private function sizeIn(Filesystem $disk, string $path): ?int
    {
        try {
            $size = $disk->size($path);
        } catch (\Throwable) {
            return null;
        }

        return is_int($size) ? $size : null;
    }

    private function megabytes(int $bytes): string
    {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
}
