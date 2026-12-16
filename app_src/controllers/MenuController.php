<?php

namespace app\controllers;

use Yii;
use app\models\MenuItem;
use app\models\Restaurant;
use yii\filters\auth\HttpBearerAuth;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

class MenuController extends FunctionController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];
        return $behaviors;
    }

    /**
     * GET /restaurant/menu — меню своего ресторана для сотрудника или любое
     * меню для администратора.
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['admin', 'restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        $query = MenuItem::find();

        if ($user->role === 'restaurant') {
            if ($user->restaurant_id === null) {
                return $this->forbidden();
            }
            $query->andWhere(['restaurant_id' => $user->restaurant_id]);
        } else {
            $restaurantId = $this->request->get('restaurant_id');
            if ($restaurantId !== null && $restaurantId !== '') {
                if (filter_var($restaurantId, FILTER_VALIDATE_INT) === false) {
                    return $this->validationErrors(['restaurant_id' => ['Некорректный ресторан']]);
                }
                $query->andWhere(['restaurant_id' => (int)$restaurantId]);
            }
        }

        $category = trim((string)$this->request->get('category', ''));
        if ($category !== '') {
            $query->andWhere(['category' => $category]);
        }

        $isAvailable = $this->boolParam('is_available');
        if ($isAvailable !== null) {
            $query->andWhere(['is_available' => $isAvailable]);
        }

        $search = trim((string)$this->request->get('search', ''));
        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', 'name', $search],
                ['like', 'description', $search],
            ]);
        }

        $query->orderBy(['id' => SORT_ASC]);
        list($items, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (MenuItem $item) {
                return $item->toArray();
            }, $items),
            'pagination' => $pagination,
        ]);
    }

    /**
     * POST /restaurant/menu — создание блюда.
     */
    public function actionCreate()
    {
        $denied = $this->checkRole(['admin', 'restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        $data = $this->request->getBodyParams();

        if ($user->role === 'restaurant') {
            if ($user->restaurant_id === null) {
                return $this->forbidden();
            }
            if (!array_key_exists('restaurant_id', $data) || (int)$data['restaurant_id'] !== (int)$user->restaurant_id) {
                return $this->validationErrors([
                    'restaurant_id' => ['Сотрудник может создавать блюда только для своего ресторана'],
                ]);
            }
        }

        $model = new MenuItem();
        $model->load($data, '');
        $model->image_path = null;

        if (!$model->validate()) {
            return $this->validation($model);
        }
        if (!$model->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(201, ['data' => $model->toArray()]);
    }

    /**
     * PUT/PATCH /restaurant/menu/<id> — изменение блюда.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['admin', 'restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        $model = MenuItem::findOne((int)$id);
        if ($model === null) {
            return $this->notFound('id', 'Блюдо не найдено');
        }
        if ($user->role === 'restaurant' && (int)$model->restaurant_id !== (int)$user->restaurant_id) {
            return $this->forbidden();
        }

        $data = $this->request->getBodyParams();
        if ($user->role === 'restaurant'
            && array_key_exists('restaurant_id', $data)
            && (int)$data['restaurant_id'] !== (int)$user->restaurant_id
        ) {
            return $this->validationErrors([
                'restaurant_id' => ['Сотрудник может изменять блюда только своего ресторана'],
            ]);
        }

        $model->load($data, '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        if (!$model->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $model->toArray()]);
    }

    /**
     * DELETE /restaurant/menu/<id> — удаление блюда.
     */
    public function actionDelete($id)
    {
        $denied = $this->checkRole(['admin', 'restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        $model = MenuItem::findOne((int)$id);
        if ($model === null) {
            return $this->notFound('id', 'Блюдо не найдено');
        }
        if ($user->role === 'restaurant' && (int)$model->restaurant_id !== (int)$user->restaurant_id) {
            return $this->forbidden();
        }

        $imagePath = $model->image_path;
        if (!$model->delete()) {
            return $this->error(500, 'Internal Server Error', []);
        }
        $this->deleteUploadedFile($imagePath);

        return $this->send(204);
    }

    /**
     * POST /menu/upload — загрузка изображения блюда (multipart/form-data).
     */
    public function actionUpload()
    {
        $denied = $this->checkRole(['admin', 'restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        $menuItemId = $this->request->post('menu_item_id');
        if ($menuItemId === null || $menuItemId === '' || filter_var($menuItemId, FILTER_VALIDATE_INT) === false) {
            return $this->validationErrors(['menu_item_id' => ['Укажите существующее блюдо']]);
        }

        $item = MenuItem::findOne((int)$menuItemId);
        if ($item === null) {
            return $this->notFound('menu_item_id', 'Блюдо не найдено');
        }
        if ($user->role === 'restaurant' && (int)$item->restaurant_id !== (int)$user->restaurant_id) {
            return $this->forbidden();
        }

        $file = UploadedFile::getInstanceByName('image');
        if ($file === null || $file->error !== UPLOAD_ERR_OK) {
            return $this->validationErrors(['image' => ['Файл изображения не загружен']]);
        }

        $extension = strtolower((string)$file->extension);
        $mimeType = FileHelper::getMimeType($file->tempName);
        if (!in_array($extension, ['jpg', 'jpeg', 'png'], true)
            || !in_array($mimeType, ['image/jpeg', 'image/png'], true)
            || $file->size > 5 * 1024 * 1024
        ) {
            return $this->validationErrors([
                'image' => ['Допустимы только JPG, JPEG, PNG; не более 5 МБ'],
            ]);
        }

        $uploadDir = Yii::$app->basePath . '/assets/upload';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        $fileName = hash('sha256', $file->baseName . microtime(true) . random_bytes(16)) . '.' . $extension;
        $path = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
        if (!$file->saveAs($path)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        $oldImagePath = $item->image_path;
        $item->image_path = '/assets/upload/' . $fileName;
        if (!$item->save(false)) {
            @unlink($path);
            return $this->error(500, 'Internal Server Error', []);
        }

        $this->deleteUploadedFile($oldImagePath);

        return $this->send(204);
    }
}
