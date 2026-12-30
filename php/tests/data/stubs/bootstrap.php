<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4).'/vendor/autoload.php';
require_once __DIR__.'/framework_stubs.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Tests\\Unit\\PHPStan\\data\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__).'/'.str_replace('\\', '/', $relative).'.php';
    if (is_file($path)) {
        require_once $path;
    }
});
