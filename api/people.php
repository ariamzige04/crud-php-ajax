<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Session.php';
require_once __DIR__ . '/../app/SecurityHeaders.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/PersonRepository.php';
require_once __DIR__ . '/../app/Response.php';
require_once __DIR__ . '/../app/Validator.php';
require_once __DIR__ . '/../app/Csrf.php';
require_once __DIR__ . '/../app/RateLimiter.php';

Session::start();
SecurityHeaders::apply();

$config = require __DIR__ . '/../app/config.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $repository = new PersonRepository((new Database($config))->getConnection());

    if ($method !== 'GET') {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Csrf::validate($csrfToken)) {
            Response::json([
                'success' => false,
                'message' => 'Token de seguridad inválido o expirado.',
            ], 419);
        }

        if (RateLimiter::tooManyAttempts('people_write', 30, 60)) {
            Response::json([
                'success' => false,
                'message' => 'Demasiadas operaciones en poco tiempo. Intenta de nuevo en unos segundos.',
            ], 429);
        }
    }

    switch ($method) {
        case 'GET':
            $id = Validator::positiveId($_GET['id'] ?? null);

            if ($id !== null) {
                $person = $repository->find($id);

                if ($person === null) {
                    Response::json([
                        'success' => false,
                        'message' => 'Registro no encontrado.',
                    ], 404);
                }

                Response::json([
                    'success' => true,
                    'data' => $person,
                ]);
            }

            $search = Validator::search($_GET['search'] ?? '');
            $page = Validator::page($_GET['page'] ?? 1);
            $perPage = Validator::perPage($_GET['per_page'] ?? 10);
            $total = $repository->count($search);
            $totalPages = max(1, (int)ceil($total / $perPage));

            if ($page > $totalPages) {
                $page = $totalPages;
            }

            $offset = ($page - 1) * $perPage;

            Response::json([
                'success' => true,
                'data' => $repository->all($search, $perPage, $offset),
                'meta' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => $totalPages,
                    'offset' => $offset,
                    'search' => $search,
                ],
            ]);

        case 'POST':
            $payload = readJsonPayload();
            $validation = Validator::person($payload);

            if (!$validation['valid']) {
                Response::json([
                    'success' => false,
                    'message' => 'Hay campos inválidos.',
                    'errors' => $validation['errors'],
                ], 422);
            }

            $newId = $repository->create($validation['data']);

            Response::json([
                'success' => true,
                'message' => 'Registro creado correctamente.',
                'data' => $repository->find($newId),
            ], 201);

        case 'PUT':
            $id = Validator::positiveId($_GET['id'] ?? null);

            if ($id === null) {
                Response::json([
                    'success' => false,
                    'message' => 'ID inválido.',
                ], 400);
            }

            if ($repository->find($id) === null) {
                Response::json([
                    'success' => false,
                    'message' => 'Registro no encontrado.',
                ], 404);
            }

            $payload = readJsonPayload();
            $validation = Validator::person($payload);

            if (!$validation['valid']) {
                Response::json([
                    'success' => false,
                    'message' => 'Hay campos inválidos.',
                    'errors' => $validation['errors'],
                ], 422);
            }

            $repository->update($id, $validation['data']);

            Response::json([
                'success' => true,
                'message' => 'Registro actualizado correctamente.',
                'data' => $repository->find($id),
            ]);

        case 'DELETE':
            $id = Validator::positiveId($_GET['id'] ?? null);

            if ($id === null) {
                Response::json([
                    'success' => false,
                    'message' => 'ID inválido.',
                ], 400);
            }

            if (!$repository->delete($id)) {
                Response::json([
                    'success' => false,
                    'message' => 'Registro no encontrado o ya eliminado.',
                ], 404);
            }

            Response::json([
                'success' => true,
                'message' => 'Registro eliminado correctamente.',
            ]);

        default:
            header('Allow: GET, POST, PUT, DELETE');
            Response::json([
                'success' => false,
                'message' => 'Método HTTP no permitido.',
            ], 405);
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());

    $message = ($config['app']['debug'] ?? false)
        ? $exception->getMessage()
        : 'No fue posible completar la operación de base de datos.';

    Response::json([
        'success' => false,
        'message' => $message,
    ], 500);
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    $message = ($config['app']['debug'] ?? false)
        ? $exception->getMessage()
        : 'Ocurrió un error inesperado.';

    Response::json([
        'success' => false,
        'message' => $message,
    ], 500);
}

/**
 * @return array<string, mixed>
 */
function readJsonPayload(): array
{
    $rawBody = file_get_contents('php://input') ?: '';

    if (strlen($rawBody) > 10240) {
        Response::json([
            'success' => false,
            'message' => 'El cuerpo de la petición es demasiado grande.',
        ], 413);
    }

    $payload = json_decode($rawBody, true);

    if (!is_array($payload)) {
        Response::json([
            'success' => false,
            'message' => 'El cuerpo de la petición debe ser JSON válido.',
        ], 400);
    }

    return $payload;
}
