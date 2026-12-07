<?php

return [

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

    'default' => env('FILESYSTEM_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Uploads Disk
    |--------------------------------------------------------------------------
    |
    | Disco usato per i file caricati dagli utenti (carta di circolazione,
    | foto guasti). Locale ("public") per lo sviluppo — nessuna credenziale
    | da configurare. In produzione va impostato a "s3" (Cloudflare R2,
    | vedi env R2_*): il disco locale su Laravel Cloud non è raggiungibile
    | dal layer che serve i file statici, anche dopo storage:link.
    */

    'uploads_disk' => env('UPLOADS_DISK', 'public'),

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

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Cloudflare R2 (compatibile S3). "region" è ignorata da R2 ma
        // richiesta dal driver: 'auto' è il valore convenzionale.
        // "use_path_style_endpoint" true perché richiesto dall'endpoint R2.
        's3' => [
            'driver' => 's3',
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => env('R2_REGION', 'auto'),
            'bucket' => env('R2_BUCKET'),
            'url' => env('R2_URL'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => env('R2_USE_PATH_STYLE_ENDPOINT', true),
            'throw' => false,
            'report' => false,
            // aws-sdk-php (dalla v3.3xx) calcola di default un checksum a
            // parte per le PutObject e lo valida per le GetObject ("when_
            // supported"): Cloudflare R2 non lo supporta allo stesso modo
            // di S3 e la richiesta fallisce con SignatureDoesNotMatch — in
            // pratica upload che va in errore 500 e foto già caricate che
            // non si vedono più (segnalato da Mirko 2026-12-07). "when_
            // required" disattiva il checksum salvo che l'operazione lo
            // richieda esplicitamente, comportamento compatibile con R2.
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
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
