<?php

namespace app\controllers;

use app\models\Order;
use yii\filters\auth\HttpBearerAuth;

class RestaurantOrderController extends FunctionController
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
     * GET /restaurant/orders — заказы своего ресторана.
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        if ($user->restaurant_id === null) {
            return $this->forbidden();
        }

        $query = Order::find()->where(['restaurant_id' => $user->restaurant_id]);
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
     * PATCH /restaurant/orders/<id> — изменение статуса заказа рестораном.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['restaurant']);
        if ($denied !== null) {
            return $denied;
        }

        $user = $this->currentUser();
        if ($user->restaurant_id === null) {
            return $this->forbidden();
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
        }
        if ((int)$order->restaurant_id !== (int)$user->restaurant_id) {
            return $this->forbidden();
        }

        $data = $this->request->getBodyParams();
        $newStatus = isset($data['status']) && is_string($data['status']) ? $data['status'] : null;
        if ($newStatus === null) {
            return $this->validationErrors(['status' => ['Укажите статус заказа']]);
        }

        $allowedTransitions = [
            'new' => ['accepted', 'rejected'],
            'accepted' => ['preparing'],
            'preparing' => ['ready'],
        ];
        if (!isset($allowedTransitions[$order->status])
            || !in_array($newStatus, $allowedTransitions[$order->status], true)
        ) {
            return $this->validationErrors([
                'status' => ['Недопустимый переход статуса'],
            ]);
        }

        $order->status = $newStatus;
        if ($newStatus === 'rejected' && array_key_exists('reason', $data)) {
            if (!is_string($data['reason'])) {
                return $this->validationErrors(['reason' => ['Причина должна быть строкой']]);
            }
            if (mb_strlen($data['reason']) > 500) {
                return $this->validationErrors(['reason' => ['Причина не должна превышать 500 символов']]);
            }
            $order->rejection_reason = trim($data['reason']) !== '' ? trim($data['reason']) : null;
        }

        if (!$order->validate()) {
            return $this->validation($order);
        }
        if (!$order->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $order->toApiArray()]);
    }
}
