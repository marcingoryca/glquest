<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Curriculum;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

$action = (string) ($_GET['action'] ?? '');

try {
    switch ($action) {
        case 'bootstrap':
            respond([
                'ok' => true,
                'curriculum' => Curriculum::publicData(),
                'server' => [
                    'name' => 'GLQuest',
                    'version' => GLQ_VERSION,
                    'standard' => GLQ_STANDARD,
                    'language' => GLQ_LANGUAGE,
                    'hostLanguage' => GLQ_HOST_LANGUAGE,
                    'php' => PHP_VERSION,
                    'time' => date(DATE_ATOM),
                ],
            ]);
            break;

        case 'health':
            respond([
                'ok' => true,
                'server' => [
                    'name' => 'GLQuest',
                    'version' => GLQ_VERSION,
                    'php' => PHP_VERSION,
                ],
                'standard' => GLQ_STANDARD,
                'content' => Curriculum::publicData()['totals'],
            ]);
            break;

        default:
            fail('Nieznana akcja API.', 404);
    }
} catch (\Throwable $exception) {
    error_log('[GLQuest] ' . $exception::class . ': ' . $exception->getMessage() . ' w ' . $exception->getFile() . ':' . $exception->getLine());
    fail(
        PHP_SAPI === 'cli' || (bool) ($_GET['debug'] ?? false)
            ? $exception->getMessage()
            : 'Serwer napotkał błąd podczas wykonywania operacji.',
        500
    );
}

/**
 * @param array<string, mixed> $data
 */
function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
    );
    exit;
}

function fail(string $message, int $status): never
{
    respond(['ok' => false, 'error' => $message], $status);
}
