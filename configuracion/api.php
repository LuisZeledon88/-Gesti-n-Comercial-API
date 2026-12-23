<?php

require_once __DIR__ . '/bootstrap.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function api_initialize(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Vary: Origin');

    $configuredOrigin = getenv('CORS_ORIGIN');
    $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($configuredOrigin !== false && $configuredOrigin !== '' && $requestOrigin === $configuredOrigin) {
        header('Access-Control-Allow-Origin: ' . $configuredOrigin);
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    }
}

function api_handle_preflight(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function api_json_response(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_read_json_body(): array
{
    try {
        $body = json_decode(
            file_get_contents('php://input'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $exception) {
        api_json_response(['error' => 'Solicitud JSON inválida'], 400);
    }

    if (!is_array($body)) {
        api_json_response(['error' => 'Solicitud JSON inválida'], 400);
    }

    return $body;
}

function api_require_user(): object
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($authorization === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $authorization = $value;
                break;
            }
        }
    }

    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches)) {
        api_json_response(['error' => 'No autorizado'], 401);
    }

    $secret = api_env_required('JWT_SECRET');
    if (strlen($secret) < 32) {
        throw new RuntimeException('JWT_SECRET must contain at least 32 bytes.');
    }

    try {
        $claims = JWT::decode($matches[1], new Key($secret, 'HS256'));
    } catch (UnexpectedValueException | DomainException | InvalidArgumentException $exception) {
        api_json_response(['error' => 'No autorizado'], 401);
    }

    if (!isset($claims->sub) || !is_string($claims->sub) || $claims->sub === '') {
        api_json_response(['error' => 'No autorizado'], 401);
    }

    return $claims;
}

function api_issue_token(string $cedula): array
{
    $secret = api_env_required('JWT_SECRET');
    if (strlen($secret) < 32) {
        throw new RuntimeException('JWT_SECRET must contain at least 32 bytes.');
    }

    $issuedAt = time();
    $expiresAt = $issuedAt + 3600;
    $token = JWT::encode([
        'sub' => $cedula,
        'iat' => $issuedAt,
        'exp' => $expiresAt,
    ], $secret, 'HS256');

    return [
        'access_token' => $token,
        'token_type' => 'Bearer',
        'expires_in' => $expiresAt - $issuedAt,
    ];
}

function api_read_gcm_body(string $userKey): array
{
    $payload = api_read_json_body();
    if (
        !isset($payload['iv'], $payload['tag'], $payload['ciphertext'])
        || !is_string($payload['iv'])
        || !is_string($payload['tag'])
        || !is_string($payload['ciphertext'])
    ) {
        api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
    }

    $iv = base64_decode($payload['iv'], true);
    $tag = base64_decode($payload['tag'], true);
    $ciphertext = base64_decode($payload['ciphertext'], true);

    if ($iv === false || strlen($iv) !== 12 || $tag === false || strlen($tag) !== 16 || $ciphertext === false) {
        api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
    }

    $plaintext = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        hash('sha256', $userKey, true),
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );

    if ($plaintext === false) {
        api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
    }

    try {
        $body = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
    }

    if (!is_array($body)) {
        api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
    }

    return $body;
}
