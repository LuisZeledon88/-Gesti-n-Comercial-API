<?php

require_once dirname(__DIR__) . '/configuracion/api.php';
api_initialize();
api_handle_preflight();

require_once dirname(__DIR__) . '/configuracion/conexion.php';
require_once dirname(__DIR__) . '/modelos/Proveedor.php';
require_once dirname(__DIR__) . '/modelos/Usuarios.php';

$claims = api_require_user();
$proveedor = new Proveedor();
$usuario = new Usuarios();
$llave = $usuario->ObtenerLlavePorCedula($claims->sub);

if ($llave === false) {
    api_json_response(['error' => 'No autorizado'], 401);
}

$op = $_GET['op'] ?? '';
if (!is_string($op) || $op === '') {
    api_json_response(['error' => 'Debe indicar la operación (op)'], 400);
}

$bodyOperations = ['ObtenerPorCedula', 'Insertar', 'Actualizar', 'Eliminar'];
$body = in_array($op, $bodyOperations, true) ? api_read_gcm_body($llave) : [];

switch ($op) {
    case 'ObtenerTodos':
        api_json_response($proveedor->obtener_proveedores());

    case 'ObtenerPorCedula':
        if (empty($body['cedula'])) {
            api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
        }
        $datos = $proveedor->obtener_proveedor_por_id($body['cedula']);
        api_json_response($datos ?: ['error' => 'No se encontró el proveedor'], $datos ? 200 : 404);

    case 'Insertar':
        if (empty($body['cedula']) || empty($body['nombre'])) {
            api_json_response(['error' => 'Cédula y nombre son obligatorios'], 400);
        }
        if ($proveedor->obtener_proveedor_por_id($body['cedula'])) {
            api_json_response(['error' => 'La cédula ya existe'], 409);
        }

        $proveedor->insertar_proveedor(
            $body['cedula'],
            $body['nombre'],
            $body['telefono'] ?? null,
            $body['correo'] ?? null,
            $body['direccion'] ?? null
        );
        api_json_response(['Correcto' => 'Proveedor registrado'], 201);

    case 'Actualizar':
        if (empty($body['cedula']) || empty($body['nombre'])) {
            api_json_response(['error' => 'Cédula y nombre son obligatorios'], 400);
        }
        if (!$proveedor->obtener_proveedor_por_id($body['cedula'])) {
            api_json_response(['error' => 'No se encontró el proveedor'], 404);
        }

        $proveedor->actualizar_proveedor(
            $body['cedula'],
            $body['nombre'],
            $body['telefono'] ?? null,
            $body['correo'] ?? null,
            $body['direccion'] ?? null
        );
        api_json_response(['Correcto' => 'Proveedor actualizado']);

    case 'Eliminar':
        if (empty($body['cedula'])) {
            api_json_response(['error' => 'Solicitud cifrada inválida'], 400);
        }
        if (!$proveedor->obtener_proveedor_por_id($body['cedula'])) {
            api_json_response(['error' => 'No se encontró el proveedor'], 404);
        }

        $proveedor->eliminar_proveedor($body['cedula']);
        api_json_response(['Correcto' => 'Proveedor eliminado']);

    default:
        api_json_response(['error' => 'Operación no válida'], 400);
}
