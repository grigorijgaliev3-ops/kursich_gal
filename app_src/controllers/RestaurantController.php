<?php

namespace app\controllers;

use Yii;
use app\models\MenuItem;
use app\models\Restaurant;
use yii\filters\auth\HttpBearerAuth;

class RestaurantController extends FunctionController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['index', 'view', 'menu'],
        ];
        return $behaviors;
    }

    /**
     * GET /restaurants — поиск и фильтрация ресторанов.
     */
    public function actionIndex()
    {
        $query = Restaurant::find();
        $errors = [];

        $search = trim((string)$this->request->get('search', ''));
        if (mb_strlen($search) > 100) {
            $errors['search'][] = 'Не более 100 символов';
        }
        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', 'name', $search],
                ['like', 'category', $search],
            ]);
        }

        $category = trim((string)$this->request->get('category', ''));
        if (mb_strlen($category) > 100) {
            $errors['category'][] = 'Не более 100 символов';
        }
        if ($category !== '') {
            $query->andWhere(['category' => $category]);
        }

        $isOpenRaw = $this->request->get('is_open');
        if ($isOpenRaw !== null && $isOpenRaw !== '') {
            $isOpen = filter_var($isOpenRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isOpen === null) {
                $errors['is_open'][] = 'Ожидается true или false';
            } else {
                $query->andWhere(['is_open' => $isOpen ? 1 : 0]);
            }
        }

        $from = $this->request->get('delivery_fee_from');
        $to = $this->request->get('delivery_fee_to');

        if ($from !== null && $from !== '') {
            if (!is_numeric($from) || (float)$from < 0) {
                $errors['delivery_fee_from'][] = 'Значение должно быть не меньше 0';
            } else {
                $query->andWhere(['>=', 'delivery_fee', (float)$from]);
            }
        }
        if ($to !== null && $to !== '') {
            if (!is_numeric($to) || (float)$to < 0) {
                $errors['delivery_fee_to'][] = 'Значение должно быть не меньше 0';
            } else {
                $query->andWhere(['<=', 'delivery_fee', (float)$to]);
            }
        }
        if ($from !== null && $from !== '' && $to !== null && $to !== '' && is_numeric($from) && is_numeric($to) && (float)$to < (float)$from) {
            $errors['delivery_fee_to'][] = 'Должно быть не меньше delivery_fee_from';
        }
        if ($errors !== []) {
            return $this->validationErrors($errors);
        }

        $query->orderBy(['id' => SORT_ASC]);
        list($restaurants, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (Restaurant $restaurant) {
                return $restaurant->toArray();
            }, $restaurants),
            'pagination' => $pagination,
        ]);
    }

    /**
     * GET /restaurants/<id> — карточка ресторана.
     */
    public function actionView($id)
    {
        $restaurant = Restaurant::findOne((int)$id);
        if ($restaurant === null) {
            return $this->notFound('id', 'Ресторан не найден');
        }

        return $this->send(200, ['data' => $restaurant->toArray()]);
    }

    /**
     * GET /restaurants/<id>/menu — публичное меню ресторана.
     */
    public function actionMenu($id)
    {
        $restaurant = Restaurant::findOne((int)$id);
        if ($restaurant === null) {
            return $this->notFound('id', 'Ресторан не найден');
        }

        $query = MenuItem::find()->where(['restaurant_id' => $restaurant->id]);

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
     * POST /restaurants — создание ресторана (администратор).
     */
    public function actionCreate()
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $model = new Restaurant();
        $model->load($this->request->getBodyParams(), '');

        if (!$model->validate()) {
            return $this->validation($model);
        }
        if (!$model->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(201, ['data' => $model->toArray()]);
    }

    /**
     * PUT/PATCH /restaurants/<id> — изменение ресторана (администратор).
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $model = Restaurant::findOne((int)$id);
        if ($model === null) {
            return $this->notFound('id', 'Ресторан не найден');
        }

        $model->load($this->request->getBodyParams(), '');
        if (!$model->validate()) {
            return $this->validation($model);
        }
        if (!$model->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $model->toArray()]);
    }

    /**
     * DELETE /restaurants/<id> — удаление ресторана (администратор).
     */
    public function actionDelete($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $model = Restaurant::findOne((int)$id);
        if ($model === null) {
            return $this->notFound('id', 'Ресторан не найден');
        }

        $menuItems = MenuItem::find()->where(['restaurant_id' => $model->id])->all();
        foreach ($menuItems as $item) {
            $this->deleteUploadedFile($item->image_path);
            $item->delete();
        }

        if (!$model->delete()) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(204);
    }
}
