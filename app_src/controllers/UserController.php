<?php

namespace app\controllers;

use Yii;
use app\models\Restaurant;
use app\models\User;
use yii\filters\auth\HttpBearerAuth;

class UserController extends FunctionController
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['register', 'login'],
        ];
        return $behaviors;
    }

    /**
     * POST /register — регистрация клиента.
     */
    public function actionRegister()
    {
        $data = $this->request->getBodyParams();
        $user = new User(['scenario' => 'register']);
        $user->load($data, '');

        // Публичная регистрация всегда создаёт обычного клиента.
        $user->role = 'client';
        $user->restaurant_id = null;
        $user->is_blocked = 0;
        $user->token = null;

        if (!$user->validate()) {
            return $this->validation($user);
        }

        if (!$user->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(204);
    }

    /**
     * POST /login — аутентификация по телефону и паролю.
     */
    public function actionLogin()
    {
        $data = $this->request->getBodyParams();
        $phone = isset($data['phone']) && is_string($data['phone']) ? trim($data['phone']) : '';
        $password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';

        $errors = [];
        if ($phone === '') {
            $errors['phone'][] = 'Укажите номер телефона';
        }
        if ($password === '') {
            $errors['password'][] = 'Укажите пароль';
        }
        if ($errors !== []) {
            return $this->validationErrors($errors);
        }

        $user = User::findByPhone($phone);
        if ($user === null || (int)$user->is_blocked === 1 || !$user->validatePassword($password)) {
            return $this->error(401, 'Unauthorized', [
                'phone' => 'Неверный номер телефона или пароль',
            ]);
        }

        $user->token = Yii::$app->getSecurity()->generateRandomString(32);
        if (!$user->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, [
            'data' => [
                'token' => $user->token,
            ],
        ]);
    }

    /**
     * GET /profile — данные текущего пользователя.
     */
    public function actionProfile()
    {
        return $this->send(200, [
            'data' => $this->currentUser()->toArray(),
        ]);
    }

    /**
     * PATCH /profile — изменение имени, фамилии и адреса доставки.
     */
    public function actionUpdateProfile()
    {
        $user = $this->currentUser();
        $data = $this->request->getBodyParams();

        foreach (['first_name', 'last_name', 'address'] as $attribute) {
            if (array_key_exists($attribute, $data)) {
                $user->$attribute = $data[$attribute];
            }
        }

        if (!$user->validate()) {
            return $this->validation($user);
        }
        if (!$user->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $user->toArray()]);
    }

    /**
     * GET /users — список пользователей (администратор).
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $query = User::find();

        $role = $this->request->get('role');
        if ($role !== null && $role !== '') {
            if (!in_array($role, ['client', 'restaurant', 'courier', 'admin'], true)) {
                return $this->validationErrors(['role' => ['Недопустимая роль']]);
            }
            $query->andWhere(['role' => $role]);
        }

        $blocked = $this->boolParam('is_blocked');
        if ($blocked !== null) {
            $query->andWhere(['is_blocked' => $blocked]);
        }

        $search = trim((string)$this->request->get('search', ''));
        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', 'first_name', $search],
                ['like', 'last_name', $search],
                ['like', 'phone', $search],
            ]);
        }

        $query->orderBy(['id' => SORT_ASC]);
        list($users, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (User $user) {
                return $user->toArray();
            }, $users),
            'pagination' => $pagination,
        ]);
    }

    /**
     * GET /users/<id> — информация о пользователе (администратор).
     */
    public function actionView($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $user = User::findOne((int)$id);
        if ($user === null) {
            return $this->notFound('id', 'Пользователь не найден');
        }

        return $this->send(200, ['data' => $user->toArray()]);
    }

    /**
     * PATCH /users/<id> — смена роли, привязка к ресторану и блокировка.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $user = User::findOne((int)$id);
        if ($user === null) {
            return $this->notFound('id', 'Пользователь не найден');
        }

        $data = $this->request->getBodyParams();
        $errors = [];

        $newRole = $user->role;
        if (array_key_exists('role', $data)) {
            if (!is_string($data['role']) || !in_array($data['role'], ['client', 'restaurant', 'courier', 'admin'], true)) {
                $errors['role'][] = 'Недопустимая роль';
            } else {
                $newRole = $data['role'];
            }
        }

        $newRestaurantId = $user->restaurant_id;
        if (array_key_exists('restaurant_id', $data)) {
            if ($data['restaurant_id'] === null || $data['restaurant_id'] === '') {
                $newRestaurantId = null;
            } elseif (filter_var($data['restaurant_id'], FILTER_VALIDATE_INT) !== false) {
                $newRestaurantId = (int)$data['restaurant_id'];
            } else {
                $errors['restaurant_id'][] = 'Некорректный ресторан';
            }
        }

        if ($newRole === 'restaurant') {
            if ($newRestaurantId === null) {
                $errors['restaurant_id'][] = 'Для роли restaurant необходимо указать ресторан';
            } elseif (Restaurant::findOne($newRestaurantId) === null) {
                $errors['restaurant_id'][] = 'Ресторан не найден';
            }
        } else {
            $newRestaurantId = null;
        }

        $newBlocked = (int)$user->is_blocked;
        if (array_key_exists('is_blocked', $data)) {
            $blocked = filter_var($data['is_blocked'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($blocked === null) {
                $errors['is_blocked'][] = 'Ожидается 0 или 1';
            } else {
                $newBlocked = $blocked ? 1 : 0;
            }
        }

        if ($errors !== []) {
            return $this->validationErrors($errors);
        }

        $user->role = $newRole;
        $user->restaurant_id = $newRestaurantId;
        $user->is_blocked = $newBlocked;

        if (!$user->validate()) {
            return $this->validation($user);
        }
        if (!$user->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $user->toArray()]);
    }

    /**
     * DELETE /users/<id> — удаление пользователя (администратор).
     */
    public function actionDelete($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $user = User::findOne((int)$id);
        if ($user === null) {
            return $this->notFound('id', 'Пользователь не найден');
        }

        if (!$user->delete()) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(204);
    }
}
