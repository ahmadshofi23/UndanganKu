<?php

use App\Enums\Antrean;
use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Horizon Name
    |--------------------------------------------------------------------------
    |
    | This name appears in notifications and in the Horizon UI. Unique names
    | can be useful while running multiple instances of Horizon within an
    | application, allowing you to identify the Horizon you're viewing.
    |
    */

    'name' => env('HORIZON_NAME'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Domain
    |--------------------------------------------------------------------------
    |
    | This is the subdomain where Horizon will be accessible from. If this
    | setting is null, Horizon will reside under the same domain as the
    | application. Otherwise, this value will serve as the subdomain.
    |
    */

    'domain' => env('HORIZON_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Path
    |--------------------------------------------------------------------------
    |
    | This is the URI path where Horizon will be accessible from. Feel free
    | to change this path to anything you like. Note that the URI will not
    | affect the paths of its internal API that aren't exposed to users.
    |
    */

    'path' => env('HORIZON_PATH', 'horizon'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Redis Connection
    |--------------------------------------------------------------------------
    |
    | This is the name of the Redis connection where Horizon will store the
    | meta information required for it to function. It includes the list
    | of supervisors, failed jobs, job metrics, and other information.
    |
    */

    'use' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Horizon Redis Prefix
    |--------------------------------------------------------------------------
    |
    | This prefix will be used when storing all Horizon data in Redis. You
    | may modify the prefix when you are running multiple installations
    | of Horizon on the same server so that they don't have problems.
    |
    */

    'prefix' => env(
        'HORIZON_PREFIX',
        // env() bisa mengembalikan bool untuk nilai seperti "true".
        Str::slug((string) env('APP_NAME', 'laravel'), '_').'_horizon:'
    ),

    /*
    |--------------------------------------------------------------------------
    | Horizon Route Middleware
    |--------------------------------------------------------------------------
    |
    | These middleware will get attached onto each Horizon route, giving you
    | the chance to add your own middleware to this list or change any of
    | the existing middleware. Or, you can simply stick with this list.
    |
    */

    /*
     * Papan ini memperlihatkan muatan job, yang memuat data pelanggan, jadi
     * ia melewati pintu yang sama dengan dashboard: login, akun aktif, dan
     * faktor kedua. Gerbang viewHorizon saja tidak cukup karena di
     * lingkungan local Horizon melewatinya.
     */
    'middleware' => ['web', 'auth', 'active', '2fa'],

    /*
    |--------------------------------------------------------------------------
    | Queue Wait Time Thresholds
    |--------------------------------------------------------------------------
    |
    | This option allows you to configure when the LongWaitDetected event
    | will be fired. Every connection / queue combination may have its
    | own, unique threshold (in seconds) before this event is fired.
    |
    */

    'waits' => [
        'redis:default' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Job Trimming Times
    |--------------------------------------------------------------------------
    |
    | Here you can configure for how long (in minutes) you desire Horizon to
    | persist the recent and failed jobs. Typically, recent jobs are kept
    | for one hour while all failed jobs are stored for an entire week.
    |
    */

    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],

    /*
    |--------------------------------------------------------------------------
    | Silenced Jobs
    |--------------------------------------------------------------------------
    |
    | Silencing a job will instruct Horizon to not place the job in the list
    | of completed jobs within the Horizon dashboard. This setting may be
    | used to fully remove any noisy jobs from the completed jobs list.
    |
    */

    'silenced' => [
        // App\Jobs\ExampleJob::class,
    ],

    'silenced_tags' => [
        // 'notifications',
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics
    |--------------------------------------------------------------------------
    |
    | Here you can configure how many snapshots should be kept to display in
    | the metrics graph. This will get used in combination with Horizon's
    | `horizon:snapshot` schedule to define how long to retain metrics.
    |
    */

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fast Termination
    |--------------------------------------------------------------------------
    |
    | When this option is enabled, Horizon's "terminate" command will not
    | wait on all of the workers to terminate unless the --wait option
    | is provided. Fast termination can shorten deployment delay by
    | allowing a new instance of Horizon to start while the last
    | instance will continue to terminate each of its workers.
    |
    */

    'fast_termination' => false,

    /*
    |--------------------------------------------------------------------------
    | Memory Limit (MB)
    |--------------------------------------------------------------------------
    |
    | This value describes the maximum amount of memory the Horizon master
    | supervisor may consume before it is terminated and restarted. For
    | configuring these limits on your workers, see the next section.
    |
    */

    'memory_limit' => 64,

    /*
    |--------------------------------------------------------------------------
    | Queue Worker Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may define the queue worker settings used by your application
    | in all environments. These supervisors and settings handle all your
    | queued jobs and will be provisioned by Horizon during deployment.
    |
    */

    /*
     * Tiga supervisor, bukan satu.
     *
     * Satu antrean berarti satu kepala antrean: impor 500 tamu atau PDF
     * 2000 ucapan yang sedang dikerjakan menahan setiap notifikasi di
     * belakangnya sampai selesai. Nama antreannya ada di App\Enums\Antrean
     * supaya ejaan di sini dan di job tidak bisa berbeda — kalau berbeda,
     * job masuk Redis dan tidak pernah diambil siapa pun, tanpa galat.
     *
     * Anggaran memorinya dihitung, bukan ditebak. Satu worker memegang
     * ~50 MB hanya untuk memuat Laravel; yang menambah di atas itu hanya
     * pekerjaan gambar, yang butuh ~114 MB untuk foto 24 MP — batas atas
     * yang ditegakkan MediaDimensions. Karena hanya supervisor `media`
     * yang menjalankannya dan prosesnya satu, puncaknya terkunci di
     * sekitar 165 MB betapa pun banyaknya foto diunggah serentak:
     *
     *   umum    2 x  ~55 MB  = 110 MB
     *   media   1 x ~165 MB  = 165 MB
     *   berkas  1 x  ~90 MB  =  90 MB   (dompdf, bukan gambar)
     *                          -------
     *                          ~365 MB
     *
     * Inilah alasan pemisahan ini lebih aman daripada satu kolam berisi
     * tiga worker: di satu kolam, ketiganya bisa sama-sama memegang foto.
     */
    'defaults' => [
        'umum' => [
            'connection' => 'redis',
            'queue' => [Antrean::Umum->value],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 0,
            'memory' => 128,
            'tries' => 1,
            'timeout' => 60,
            'nice' => 0,
        ],

        'media' => [
            'connection' => 'redis',
            'queue' => [Antrean::Media->value],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 0,
            /*
             * 128 seperti yang lain, dan memang tidak akan pernah
             * menyala untuk pekerjaan gambar: buffer piksel libgd
             * dialokasikan di luar manajer memori Zend, jadi
             * memory_get_usage() yang dibaca Horizon tidak melihatnya.
             * Yang benar-benar menahan puncaknya adalah MediaDimensions
             * di sisi unggahan dan maxProcesses 1 di sini.
             */
            'memory' => 128,
            'tries' => 1,
            // ProcessInvitationMedia menyatakan timeout 120; worker yang
            // lebih pendek akan memotongnya di tengah jalan.
            'timeout' => 180,
            'nice' => 0,
        ],

        'berkas' => [
            'connection' => 'redis',
            'queue' => [Antrean::Berkas->value],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 0,
            'memory' => 192,
            'tries' => 1,
            /*
             * Paling longgar: RenderWishBook menyatakan timeout 900 untuk
             * buku 2000 ucapan (terukur 101 detik di mesin pengembangan,
             * beberapa kali itu di vCPU bersama), dan ImportGuests 600.
             * Worker harus lebih sabar daripada job terlama yang
             * dilayaninya, kalau tidak batas waktu job itu tidak pernah
             * berlaku.
             */
            'timeout' => 960,
            'nice' => 10,
        ],
    ],

    'environments' => [
        /*
         * Empat worker seluruhnya, bukan sepuluh di satu kolam.
         *
         * `umum` mendapat dua karena isinya pendek dan orang menunggu
         * hasilnya; `media` dan `berkas` masing-masing satu karena
         * keduanya berat dan menjalankannya berbarengan tidak
         * mempercepat apa pun di mesin dua inti — hanya memperbesar
         * puncak memori dan membuat keduanya sama-sama lambat.
         *
         * Angka ini berpasangan dengan pm.max_children di
         * ops/provision.sh dan dengan RAM servernya. Kalau servernya
         * dinaikkan, naikkan keduanya bersamaan, bukan sendiri-sendiri.
         */
        'production' => [
            'umum' => [
                'maxProcesses' => 2,
                'balanceMaxShift' => 1,
                'balanceCooldown' => 3,
            ],
            'media' => ['maxProcesses' => 1],
            'berkas' => ['maxProcesses' => 1],
        ],

        'local' => [
            'umum' => ['maxProcesses' => 2],
            'media' => ['maxProcesses' => 1],
            'berkas' => ['maxProcesses' => 1],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Watcher Configuration
    |--------------------------------------------------------------------------
    |
    | The following list of directories and files will be watched when using
    | the `horizon:listen` command. Whenever any directories or files are
    | changed, Horizon will automatically restart to apply all changes.
    |
    */

    'watch' => [
        'app',
        'bootstrap',
        'config/**/*.php',
        'database/**/*.php',
        'public/**/*.php',
        'resources/**/*.php',
        'routes',
        'composer.lock',
        'composer.json',
        '.env',
    ],
];
