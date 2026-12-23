<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[API] Unhandled %s: %s',
        get_class($exception),
        $exception->getMessage()
    ));

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode(['error' => 'Error interno del servidor']);
    exit;
});

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv\Dotenv::createUnsafeImmutable(dirname(__DIR__))->safeLoad();

function api_env_required(string $name, bool $allowEmpty = false): string
{
    $value = getenv($name);

    if ($value === false || (!$allowEmpty && trim($value) === '')) {
        throw new RuntimeException(sprintf('Required environment variable is missing: %s', $name));
    }

    return $value;
}
