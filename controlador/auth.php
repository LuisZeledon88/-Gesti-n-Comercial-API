<?php

require_once dirname(__DIR__) . '/configuracion/api.php';
api_initialize();
api_handle_preflight();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST, OPTIONS');
    api_json_response(['error' => 'Método no permitido'], 405);
}

require_once dirname(__DIR__) . '/configuracion/conexion.php';
require_once dirname(__DIR__) . '/modelos/Usuarios.php';

$body = api_read_json_body();
if (
    !isset($body['cedula'], $body['password'])
    || !is_string($body['cedula'])
    || !is_string($body['password'])
    || $body['cedula'] === ''
    || $body['password'] === ''
) {
    api_json_response(['error' => 'Cédula y contraseña son obligatorias'], 400);
}

$usuario = new Usuarios();
$credenciales = $usuario->ObtenerCredencialesPorCedula($body['cedula']);

if (
    !$credenciales
    || !is_string($credenciales['password_hash'] ?? null)
    || !password_verify($body['password'], $credenciales['password_hash'])
) {
    api_json_response(['error' => 'Credenciales inválidas'], 401);
}

api_json_response(api_issue_token((string) $credenciales['cedula']));
