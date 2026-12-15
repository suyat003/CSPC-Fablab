<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // Uploads kept in an S3 bucket (UPLOADS_STORAGE=s3), passed through to
        // the browser. Outside the web group on purpose: an image needs no
        // session or cookie, and the session would cost a database round trip
        // for every picture on the page.
        then: function (): void {
            \Illuminate\Support\Facades\Route::get('/files/{path}', \App\Http\Controllers\UploadedFileController::class)
                ->where('path', '.+')
                ->name('files.show');
        },
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('notifications:check-overdue-pos')->dailyAt('07:00');
        // Just after midnight, so an order gets the whole of its final day.
        $schedule->command('orders:close-expired-prs')->dailyAt('00:15');
        // Likewise for a final price the customer never checked out.
        $schedule->command('orders:close-unclaimed-prices')->dailyAt('00:20');
        // First of the month, once the previous month is a closed book.
        $schedule->command('stock:retune-thresholds')->monthlyOn(1, '01:30');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // Signed-in pages are never kept by the browser, so Back after
        // signing out can't show one again.
        $middleware->web(append: [
            \App\Http\Middleware\NoStoreWhenSignedIn::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'verified.account' => \App\Http\Middleware\EnsureAccountVerified::class,
            // The Privacy Policy first, for a browser that hasn't accepted it.
            'privacy.accepted' => \App\Http\Middleware\EnsurePrivacyPolicyAccepted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
