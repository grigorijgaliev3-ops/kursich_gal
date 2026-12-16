<?php

namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\web\Response;

/**
 * Базовый контроллер REST API: единый формат ответов и ошибок.
 */
class FunctionController extends Controller
{
    public function init()
    {
        parent::init();
        Yii::$app->response->format = Response::FORMAT_JSON;
    }

    protected function send($code, $data = null)
    {
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_JSON;
        $response->statusCode = (int)$code;
        $response->data = $data;
        return $response;
    }

    protected function error($code, $message, array $errors = [])
    {
        return $this->send($code, [
            'error' => [
                'code' => (int)$code,
                'message' => $message,
                'errors' => $errors === [] ? (object)[] : $errors,
            ],
        ]);
    }

    protected function validation($model)
    {
        return $this->error(422, 'Validation error', $model->getErrors());
    }

    protected function validationErrors(array $errors)
    {
        return $this->error(422, 'Validation error', $errors);
    }

    protected function notFound($field, $message)
    {
        return $this->error(404, 'Not Found', [$field => [$message]]);
    }

    protected function forbidden()
    {
        return $this->error(403, 'Forbidden', []);
    }

    protected function currentUser()
    {
        return Yii::$app->user->identity;
    }

    /**
     * Проверяет роль текущего пользователя. Возвращает Response при ошибке
     * или null, если доступ разрешён.
     */
    protected function checkRole(array $roles)
    {
        $user = $this->currentUser();
        if ($user === null) {
            return $this->error(401, 'Unauthorized', []);
        }
        if (!in_array($user->role, $roles, true)) {
            return $this->forbidden();
        }
        return null;
    }

    protected function paginationParams()
    {
        $page = (int)Yii::$app->request->get('page', 1);
        $perPage = (int)Yii::$app->request->get('per_page', 20);

        if ($page < 1) {
            $page = 1;
        }
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        return [$page, $perPage];
    }

    /**
     * Применяет пагинацию к ActiveQuery и возвращает [items, pagination].
     */
    protected function paginate($query, $defaultPerPage = 20)
    {
        list($page, $perPage) = $this->paginationParams();
        if ($defaultPerPage !== 20 && (int)Yii::$app->request->get('per_page', 0) === 0) {
            $perPage = $defaultPerPage;
        }

        $total = (int)$query->count();
        $items = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->all();

        return [
            $items,
            [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int)ceil($total / $perPage) : 0,
            ],
        ];
    }

    protected function boolParam($name)
    {
        $value = Yii::$app->request->get($name);
        if ($value === null || $value === '') {
            return null;
        }
        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $filtered === null ? null : ($filtered ? 1 : 0);
    }

    protected function deleteUploadedFile($imagePath)
    {
        if (!$imagePath || !is_string($imagePath)) {
            return;
        }

        $uploadDir = realpath(Yii::$app->basePath . '/assets/upload');
        if ($uploadDir === false) {
            return;
        }

        $fileName = basename($imagePath);
        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
        $real = realpath($fullPath);

        if ($real !== false && strpos($real, $uploadDir . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
            @unlink($real);
        }
    }
}
