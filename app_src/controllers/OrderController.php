<?php

namespace app\controllers;

use Yii;
use app\models\MenuItem;
use app\models\Order;
use app\models\OrderItem;
use app\models\Restaurant;
use yii\filters\auth\HttpBearerAuth;

class OrderController extends FunctionController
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
     * GET /orders — список заказов текущего клиента.
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['client']);
        if ($denied !== null) {
            return $denied;
        }

        $query = Order::find()
            ->where(['client_id' => $this->currentUser()->id]);

        $status = $this->request->get('status');
        if ($status !== null && $status !== '') {
            $query->andWhere(['status' => $status]);
        }

        $query->orderBy(['id' => SORT_DESC]);
        list($orders, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (Order $order) {
                return $order->toApiArray();
            }, $orders),
            'pagination' => $pagination,
        ]);
    }

    /**
     * GET /orders/<id> — информация о своём заказе.
     */
    public function actionView($id)
    {
        $denied = $this->checkRole(['client']);
        if ($denied !== null) {
            return $denied;
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
        }
        if ((int)$order->client_id !== (int)$this->currentUser()->id) {
            return $this->forbidden();
        }

        return $this->send(200, ['data' => $order->toApiArray(true)]);
    }

    /**
     * POST /orders — оформление заказа.
     */
    public function actionCreate()
    {
        $denied = $this->checkRole(['client']);
        if ($denied !== null) {
            return $denied;
        }

        $data = $this->request->getBodyParams();
        $errors = [];

        $restaurantId = $data['restaurant_id'] ?? null;
        $restaurant = null;
        if ($restaurantId === null || filter_var($restaurantId, FILTER_VALIDATE_INT) === false || (int)$restaurantId <= 0) {
            $errors['restaurant_id'][] = 'Укажите ресторан';
        } else {
            $restaurant = Restaurant::findOne((int)$restaurantId);
            if ($restaurant === null) {
                $errors['restaurant_id'][] = 'Ресторан не найден';
            } elseif ((int)$restaurant->is_open !== 1) {
                $errors['restaurant_id'][] = 'Ресторан закрыт для приёма заказов';
            }
        }

        $address = isset($data['address']) && is_string($data['address']) ? trim($data['address']) : '';
        if (mb_strlen($address) < 10 || mb_strlen($address) > 255) {
            $errors['address'][] = 'Адрес доставки должен содержать от 10 до 255 символов';
        }

        $comment = null;
        if (array_key_exists('comment', $data) && $data['comment'] !== null) {
            if (!is_string($data['comment'])) {
                $errors['comment'][] = 'Комментарий должен быть строкой';
            } else {
                $comment = trim($data['comment']);
                if (mb_strlen($comment) > 500) {
                    $errors['comment'][] = 'Комментарий не должен превышать 500 символов';
                }
                if ($comment === '') {
                    $comment = null;
                }
            }
        }

        $payment = isset($data['payment']) && is_string($data['payment']) ? $data['payment'] : '';
        if (!in_array($payment, ['cash', 'card'], true)) {
            $errors['payment'][] = 'Допустимые способы оплаты: cash или card';
        }

        $rawItems = $data['items'] ?? null;
        $preparedItems = [];
        $subtotal = 0.0;

        if (!is_array($rawItems) || count($rawItems) < 1) {
            $errors['items'][] = 'Добавьте хотя бы одно блюдо';
        } elseif (count($rawItems) > 50) {
            $errors['items'][] = 'Заказ не может содержать более 50 позиций';
        } else {
            $menuIds = [];
            foreach ($rawItems as $line) {
                if (!is_array($line)
                    || !isset($line['menu_item_id'])
                    || filter_var($line['menu_item_id'], FILTER_VALIDATE_INT) === false
                    || !isset($line['quantity'])
                    || filter_var($line['quantity'], FILTER_VALIDATE_INT) === false
                ) {
                    $errors['items'][] = 'Каждая позиция должна содержать целые menu_item_id и quantity';
                    continue;
                }

                $menuId = (int)$line['menu_item_id'];
                $quantity = (int)$line['quantity'];
                if ($menuId <= 0 || $quantity < 1 || $quantity > 20) {
                    $errors['items'][] = 'Количество блюда должно быть от 1 до 20';
                    continue;
                }

                $preparedItems[] = [
                    'menu_item_id' => $menuId,
                    'quantity' => $quantity,
                ];
                $menuIds[] = $menuId;
            }

            if ($preparedItems !== []) {
                $menu = MenuItem::find()
                    ->where(['id' => array_values(array_unique($menuIds))])
                    ->indexBy('id')
                    ->all();

                foreach ($preparedItems as $index => $line) {
                    $menuItem = $menu[$line['menu_item_id']] ?? null;
                    if ($menuItem === null) {
                        $errors['items'][] = 'Блюдо не найдено';
                        continue;
                    }
                    if ($restaurant !== null && (int)$menuItem->restaurant_id !== (int)$restaurant->id) {
                        $errors['items'][] = 'Все блюда должны относиться к одному ресторану';
                        continue;
                    }
                    if ((int)$menuItem->is_available !== 1) {
                        $errors['items'][] = 'Блюдо «' . $menuItem->name . '» недоступно';
                        continue;
                    }
                    $line['price'] = (float)$menuItem->price;
                    $line['name'] = $menuItem->name;
                    $preparedItems[$index] = $line;
                    $subtotal += $line['price'] * $line['quantity'];
                }
            }
        }

        if ($restaurant !== null
            && $preparedItems !== []
            && !isset($errors['items'])
            && $subtotal < (float)$restaurant->min_order
        ) {
            $errors['items'][] = 'Сумма заказа должна быть не меньше минимальной суммы ресторана';
        }

        if ($errors !== []) {
            foreach ($errors as $field => $messages) {
                $errors[$field] = array_values(array_unique($messages));
            }
            return $this->validationErrors($errors);
        }

        $total = $subtotal + (float)$restaurant->delivery_fee;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $order = new Order();
            $order->client_id = $this->currentUser()->id;
            $order->restaurant_id = $restaurant->id;
            $order->courier_id = null;
            $order->status = 'new';
            $order->address = $address;
            $order->comment = $comment;
            $order->payment = $payment;
            $order->total_price = $total;
            $order->rejection_reason = null;

            if (!$order->save(false)) {
                throw new \RuntimeException('Не удалось сохранить заказ');
            }

            foreach ($preparedItems as $line) {
                $item = new OrderItem();
                $item->order_id = $order->id;
                $item->menu_item_id = $line['menu_item_id'];
                $item->name = $line['name'];
                $item->price = $line['price'];
                $item->quantity = $line['quantity'];
                if (!$item->save(false)) {
                    throw new \RuntimeException('Не удалось сохранить позицию заказа');
                }
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(201, ['data' => $order->toApiArray()]);
    }

    /**
     * PATCH /orders/<id> — изменение адреса и комментария до подтверждения.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['client']);
        if ($denied !== null) {
            return $denied;
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
        }
        if ((int)$order->client_id !== (int)$this->currentUser()->id) {
            return $this->forbidden();
        }
        if ($order->status !== 'new') {
            return $this->validationErrors([
                'status' => ['Заказ уже подтверждён'],
            ]);
        }

        $data = $this->request->getBodyParams();
        if (array_key_exists('address', $data)) {
            $order->address = $data['address'];
        }
        if (array_key_exists('comment', $data)) {
            $order->comment = $data['comment'];
        }

        if (!$order->validate()) {
            return $this->validation($order);
        }
        if (!$order->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $order->toApiArray()]);
    }

    /**
     * DELETE /orders/<id> — отмена активного заказа клиентом.
     */
    public function actionDelete($id)
    {
        $denied = $this->checkRole(['client']);
        if ($denied !== null) {
            return $denied;
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
        }
        if ((int)$order->client_id !== (int)$this->currentUser()->id) {
            return $this->forbidden();
        }
        if (!in_array($order->status, ['new', 'accepted', 'preparing', 'ready'], true)) {
            return $this->validationErrors([
                'status' => ['Заказ нельзя отменить в текущем статусе'],
            ]);
        }

        $order->status = 'cancelled';
        if (!$order->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(204);
    }
}
