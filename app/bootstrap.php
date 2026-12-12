<?php

declare(strict_types=1);

/**
 * GLQuest bootstrap.
 *
 * A deliberately tiny, dependency-free application layer. GLQuest serves a
 * static curriculum: there is no code execution and no compiler anywhere in
 * the stack. The browser is a single-page app fed by public/api.php.
 */

define('GLQ_ROOT', dirname(__DIR__));
define('GLQ_APP', GLQ_ROOT . '/app');
define('GLQ_CONTENT', GLQ_ROOT . '/content');
define('GLQ_STORAGE', GLQ_ROOT . '/storage');
define('GLQ_LOGS', GLQ_STORAGE . '/logs');
define('GLQ_VERSION', '1.0.0');
define('GLQ_STANDARD', 'OpenGL 4.6 Core');
define('GLQ_LANGUAGE', 'GLSL 4.60');
define('GLQ_HOST_LANGUAGE', 'C++20');

foreach ([GLQ_STORAGE, GLQ_LOGS] as $directory) {
    if (!is_dir($directory)) {
        @mkdir($directory, 0775, true);
    }
}

date_default_timezone_set('Europe/Warsaw');
mb_internal_encoding('UTF-8');

$isCli = PHP_SAPI === 'cli';
ini_set('display_errors', $isCli ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', GLQ_LOGS . '/php-error.log');
error_reporting(E_ALL);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = GLQ_APP . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($path)) {
        require $path;
    }
});
