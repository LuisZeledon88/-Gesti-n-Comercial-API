<?php

require_once dirname(__DIR__) . '/configuracion/api.php';
api_initialize();
api_handle_preflight();

require_once dirname(__DIR__) . '/configuracion/conexion.php';
require_once dirname(__DIR__) . '/modelos/Categoria.php';

api_require_user();
$categoria = new Categoria();
$metodo = $_SERVER['REQUEST_METHOD'] ?? '';
$id = $_GET['id'] ?? null;

switch ($metodo) {
    case 'GET':
        if ($id !== null && $id !== '') {
            $datos = $categoria->obtener_categoria_por_id($id);
            api_json_response($datos ?: ['error' => 'No se encontró la categoría'], $datos ? 200 : 404);
        }
        api_json_response($categoria->obtener_categorias());

    case 'POST':
        $body = api_read_json_body();
        if (empty($body['id']) || empty($body['nombre'])) {
            api_json_response(['error' => 'ID y nombre son obligatorios'], 400);
        }
        if ($categoria->obtener_categoria_por_id($body['id'])) {
            api_json_response(['error' => 'El ID ya existe'], 409);
        }

        $categoria->insertar_categoria($body['id'], $body['nombre']);
        api_json_response(['success' => true, 'mensaje' => 'Categoría creada'], 201);

    case 'PUT':
        $body = api_read_json_body();
        if (empty($body['id']) || empty($body['nombre'])) {
            api_json_response(['error' => 'ID y nombre son obligatorios'], 400);
        }
        if (!$categoria->obtener_categoria_por_id($body['id'])) {
            api_json_response(['error' => 'No se encontró la categoría'], 404);
        }

        $categoria->actualizar_categoria($body['id'], $body['nombre']);
        api_json_response(['success' => true, 'mensaje' => 'Categoría actualizada']);

    case 'DELETE':
        if (empty($id)) {
            api_json_response(['error' => 'Debe enviar id por URL'], 400);
        }
        if (!$categoria->obtener_categoria_por_id($id)) {
            api_json_response(['error' => 'No se encontró la categoría'], 404);
        }

        $categoria->eliminar_categoria($id);
        api_json_response(['success' => true, 'mensaje' => 'Categoría eliminada']);

    default:
        header('Allow: GET, POST, PUT, DELETE, OPTIONS');
        api_json_response(['error' => 'Método no permitido'], 405);
}
