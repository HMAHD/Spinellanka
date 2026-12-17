<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->instance('request', Request::create('http://localhost/up'));
$kernel->bootstrap();
$origin = rtrim(config('app.url'), '/');
foreach (['/up', '/', '/services/ride', '/booking/ride', '/services/airport_pickup'] as $path) {
    $request = Request::create($origin.$path);
    $response = $kernel->handle($request);
    $ok = match ($path) {
        '/' => $response->isRedirect($origin.'/services/ride'),
        '/booking/ride' => $response->isOk() && str_contains($response->getContent(), 'ride-booking-form'),
        default => $response->isOk(),
    };
    $kernel->terminate($request, $response);
    printf("Checking %s (HTTP %d) %s\n", $path, $response->getStatusCode(), $ok ? 'OK' : 'FAILED');
    if (! $ok) {
        exit(1);
    }
}
