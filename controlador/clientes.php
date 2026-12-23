<?php

require_once dirname(__DIR__) . '/configuracion/api.php';
api_initialize();
api_handle_preflight();

require_once dirname(__DIR__) . '/configuracion/conexion.php';
require_once dirname(__DIR__) . '/modelos/Clientes.php';

api_require_user();
$cliente = new Clientes();
$op = $_GET['op'] ?? '';

if (!is_string($op) || $op === '') {
    api_json_response(['error' => 'Debe indicar la operación (op)'], 400);
}

$bodyOperations = ['ObtenerPorCedula', 'Insertar', 'Actualizar', 'Eliminar'];
$body = in_array($op, $bodyOperations, true) ? api_read_json_body() : [];

switch ($op) {
    case 'ObtenerTodos':
        api_json_response($cliente->obtener_clientes());

    case 'ObtenerPorCedula':
        if (empty($body['cedula'])) {
            api_json_response(['error' => 'Debe enviar la cédula del cliente'], 400);
        }
        $datos = $cliente->obtener_cliente_por_id($body['cedula']);
        api_json_response($datos ?: ['error' => 'No se encontró el cliente'], $datos ? 200 : 404);

    case 'Insertar':
        if (empty($body['cedula']) || empty($body['nombre'])) {
            api_json_response(['error' => 'Cédula y nombre son obligatorios'], 400);
        }
        if ($cliente->obtener_cliente_por_id($body['cedula'])) {
            api_json_response(['error' => 'La cédula ya existe'], 409);
        }

        $cliente->insertar_cliente(
            $body['cedula'],
            $body['nombre'],
            $body['telefono'] ?? null,
            $body['correo'] ?? null,
            $body['direccion'] ?? null
        );
        api_json_response(['Correcto' => 'Cliente registrado'], 201);

    case 'Actualizar':
        if (empty($body['cedula']) || empty($body['nombre'])) {
            api_json_response(['error' => 'Cédula y nombre son obligatorios'], 400);
        }
        if (!$cliente->obtener_cliente_por_id($body['cedula'])) {
            api_json_response(['error' => 'No se encontró el cliente'], 404);
        }

        $cliente->actualizar_cliente(
            $body['cedula'],
            $body['nombre'],
            $body['telefono'] ?? null,
            $body['correo'] ?? null,
            $body['direccion'] ?? null
        );
        api_json_response(['Correcto' => 'Cliente actualizado']);

    case 'Eliminar':
        if (empty($body['cedula'])) {
            api_json_response(['error' => 'Debe enviar la cédula del cliente'], 400);
        }
        if (!$cliente->obtener_cliente_por_id($body['cedula'])) {
            api_json_response(['error' => 'No se encontró el cliente'], 404);
        }

        $cliente->eliminar_cliente($body['cedula']);
        api_json_response(['Correcto' => 'Cliente eliminado']);

    default:
        api_json_response(['error' => 'Operación no válida'], 400);
}
