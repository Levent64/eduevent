<?php
declare(strict_types=1);

/*
 * Module 2 – Event management: entry point.
 *
 * Registers an autoloader for the EduEvent\Modules\Events namespace
 * (backend/src/Modules/Events/...), so index.php only needs one require_once.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'EduEvent\\Modules\\Events\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
