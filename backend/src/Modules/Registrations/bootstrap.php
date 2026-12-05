<?php
declare(strict_types=1);

/*
 * Module 4 – Participant registration and waiting list: entry point.
 *
 * Registers an autoloader for the EduEvent\Modules\Registrations namespace
 * (backend/src/Modules/Registrations/...). Module 4 reuses the auth interface,
 * the HTTP exceptions and the Request helpers of Module 2, so that bootstrap is loaded too.
 */

require_once __DIR__ . '/../Events/bootstrap.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'EduEvent\\Modules\\Registrations\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
