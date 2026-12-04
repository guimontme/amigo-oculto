<?php
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});

require __DIR__ . '/helpers.php';

if (PHP_SAPI !== 'cli') {
    $https = str_starts_with((string) getenv('APP_URL'), 'https://');
    session_name('amigo_oculto');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'secure' => $https, 'samesite' => 'Lax',
    ]);
    session_start();
}
