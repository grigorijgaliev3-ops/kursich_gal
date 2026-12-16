<?php

namespace app\controllers;

use Yii;
use app\models\Order;
use yii\filters\auth\HttpBearerAuth;

class CourierController extends FunctionController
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
     * GET /courier/orders/available — готовые заказы без курьера.
     */
    public function actionAvailable()
    {
        $denied = $this->checkRole(['courier']);
        if ($denied !== null) {
            return $denied;
        }

        $query = Order::find()
            ->where(['status' => 'ready', 'courier_id' => null])
            ->orderBy(['id' => SORT_ASC]);
        list($orders, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (Order $order) {
                return $order->toApiArray();
            }, $orders),
            'pagination' => $pagination,
        ]);
    }

    /**
     * GET /courier/orders — история доставок текущего курьера.
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['courier']);
        if ($denied !== null) {
            return $denied;
        }

        $query = Order::find()
            ->where(['courier_id' => $this->currentUser()->id]);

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
     * POST /courier/orders/<id>/accept — принятие заказа курьером.
     */
    public function actionAccept($id)
    {
        $denied = $this->checkRole(['courier']);
        if ($denied !== null) {
            return $denied;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $row = Yii::$app->db->createCommand(
                'SELECT id FROM orders WHERE id = :id FOR UPDATE',
                [':id' => (int)$id]
            )->queryOne();

            if ($row === false) {
                $transaction->rollBack();
                return $this->notFound('id', 'Заказ не найден');
            }

            $order = Order::findOne((int)$id);
            if ($order === null) {
                $transaction->rollBack();
                return $this->notFound('id', 'Заказ не найден');
            }

            if ($order->status !== 'ready' || $order->courier_id !== null) {
                $transaction->rollBack();
                return $this->validationErrors([
                    'status' => ['Заказ уже принят другим курьером или недоступен'],
                ]);
            }

            $order->courier_id = $this->currentUser()->id;
            if (!$order->save(false)) {
                throw new \RuntimeException('Не удалось назначить курьера');
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $order->toApiArray()]);
    }

    /**
     * PATCH /courier/orders/<id> — picked_up или delivered.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['courier']);
        if ($denied !== null) {
            return $denied;
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
        }
        if ($order->courier_id === null || (int)$order->courier_id !== (int)$this->currentUser()->id) {
            return $this->forbidden();
        }

        $data = $this->request->getBodyParams();
        $newStatus = isset($data['status']) && is_string($data['status']) ? $data['status'] : null;

        $allowedTransitions = [
            'ready' => ['picked_up'],
            'picked_up' => ['delivered'],
        ];
        if ($newStatus === null
            || !isset($allowedTransitions[$order->status])
            || !in_array($newStatus, $allowedTransitions[$order->status], true)
        ) {
            return $this->validationErrors([
                'status' => ['Недопустимый переход статуса'],
            ]);
        }

        $order->status = $newStatus;
        if (!$order->save(false)) {
            return $this->error(500, 'Internal Server Error', []);
        }

        return $this->send(200, ['data' => $order->toApiArray()]);
    }
}
