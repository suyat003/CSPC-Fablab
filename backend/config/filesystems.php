<?php

// Where the "public" disk writes. Left empty, uploads go to storage/app/public
// and are served to the browser through the public/storage symlink. A host that
// cannot create that symlink (shared hosting with no shell) sets
// FILESYSTEM_PUBLIC_ROOT=public/storage instead, so the disk writes to a real
// folder inside the webroot and the same URLs keep working.
$publicDiskRoot = env('FILESYSTEM_PUBLIC_ROOT');

// Where uploads are kept (ICTU suggestions #8): on this server ("local", the
// default) or in an S3 bucket ("s3"). The code never names "public" or
// "local" for an upload: it saves to "uploads" (photos, textures, design
// prints) and "documents" (the NOA and PO of Purchase Request orders), and
// this switch decides what those two are. docs/DockerDeployment.md §12.5
// says how to move to a bucket.
$uploadsOnS3 = env('UPLOADS_STORAGE', 'local') === 's3';

// One folder of the bucket. The bucket stays private: browsers get the
// files through FabLab (UploadedFileController), never from the bucket.
$bucketFolder = fn (string $folder): array => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION') ?: 'us-east-1',
    'bucket' => env('AWS_BUCKET'),
    // Only for a store that isn't Amazon's: MinIO, Cloudflare R2, Backblaze B2.
    // Blank (not just absent) must reach the SDK as "none", not as an address.
    'endpoint' => env('AWS_ENDPOINT') ?: null,
    'use_path_style_endpoint' => (bool) env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'root' => $folder,
    'visibility' => 'private',
    // Every image on a page is one request to the bucket. If the bucket stops
    // answering, each should fail within seconds rather than hold a web
    // server worker for minutes: stop connecting after 5 seconds, try twice.
    'http' => ['connect_timeout' => 5],
    'retries' => 1,
    // A bucket that can't be reached fails loudly, rather than saving a
    // path to a file that was never written.
    'throw' => true,
    'report' => false,
];

$publicDisk = [
    'driver' => 'local',
    'root' => $publicDiskRoot ? base_path($publicDiskRoot) : storage_path('app/public'),
    'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
    'visibility' => 'public',
    'throw' => false,
    'report' => false,
];

$privateDisk = [
    'driver' => 'local',
    'root' => storage_path('app/private'),
    'serve' => true,
    'throw' => false,
    'report' => false,
];

return [

    /*
    |--------------------------------------------------------------------------
    | Where uploads are kept: local or s3 (see the top of this file)
    |--------------------------------------------------------------------------
    */

    'uploads_storage' => $uploadsOnS3 ? 's3' : 'local',

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => $privateDisk,

        'public' => $publicDisk,

        // FabLab's two places for uploads. On this server they are the
        // "public" and "local" folders above, exactly as before the switch.
        'uploads' => $uploadsOnS3 ? $bucketFolder('public') : $publicDisk,
        'documents' => $uploadsOnS3 ? $bucketFolder('private') : $privateDisk,

        // The same two folders of the bucket, whatever the switch says, so
        // `php artisan uploads:copy-to-s3` can fill them before it is turned.
        's3-uploads' => $bucketFolder('public'),
        's3-documents' => $bucketFolder('private'),

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
