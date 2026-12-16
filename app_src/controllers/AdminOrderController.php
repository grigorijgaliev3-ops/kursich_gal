<?php

namespace app\controllers;

use Yii;
use app\models\Order;
use app\models\User;
use yii\filters\auth\HttpBearerAuth;

class AdminOrderController extends FunctionController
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
     * GET /admin/orders — список всех заказов с фильтрацией.
     */
    public function actionIndex()
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $query = Order::find();
        $errors = [];

        $status = $this->request->get('status');
        if ($status !== null && $status !== '') {
            if (!in_array($status, ['new', 'accepted', 'preparing', 'ready', 'picked_up', 'delivered', 'rejected', 'cancelled'], true)) {
                $errors['status'][] = 'Недопустимый статус';
            } else {
                $query->andWhere(['status' => $status]);
            }
        }

        foreach (['client_id', 'restaurant_id', 'courier_id'] as $field) {
            $value = $this->request->get($field);
            if ($value !== null && $value !== '') {
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field][] = 'Некорректное значение';
                } else {
                    $query->andWhere([$field => (int)$value]);
                }
            }
        }

        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');
        if ($dateFrom !== null && $dateFrom !== '') {
            $parsed = \DateTime::createFromFormat('Y-m-d', $dateFrom);
            if (!$parsed || $parsed->format('Y-m-d') !== $dateFrom) {
                $errors['date_from'][] = 'Формат даты: YYYY-MM-DD';
            } else {
                $query->andWhere(['>=', 'created_at', $dateFrom . ' 00:00:00']);
            }
        }
        if ($dateTo !== null && $dateTo !== '') {
            $parsed = \DateTime::createFromFormat('Y-m-d', $dateTo);
            if (!$parsed || $parsed->format('Y-m-d') !== $dateTo) {
                $errors['date_to'][] = 'Формат даты: YYYY-MM-DD';
            } else {
                $query->andWhere(['<=', 'created_at', $dateTo . ' 23:59:59']);
            }
        }
        if ($dateFrom && $dateTo && !isset($errors['date_from']) && !isset($errors['date_to']) && $dateTo < $dateFrom) {
            $errors['date_to'][] = 'Дата окончания не может быть раньше даты начала';
        }

        if ($errors !== []) {
            return $this->validationErrors($errors);
        }

        $query->orderBy(['id' => SORT_DESC]);
        list($orders, $pagination) = $this->paginate($query);

        return $this->send(200, [
            'data' => array_map(function (Order $order) {
                return $order->toApiArray(true);
            }, $orders),
            'pagination' => $pagination,
        ]);
    }

    /**
     * PATCH /admin/orders/<id> — изменение статуса и назначение курьера.
     */
    public function actionUpdate($id)
    {
        $denied = $this->checkRole(['admin']);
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
                return $this->notFound('id', 'Заказ не найден');
            }

            $order = Order::findOne((int)$id);
            if ($order === null) {
                return $this->notFound('id', 'Заказ не найден');
            }

            $data = $this->request->getBodyParams();
            $errors = [];

            $newStatus = $order->status;
            if (array_key_exists('status', $data)) {
                if (!is_string($data['status']) || $data['status'] === '') {
                    $errors['status'][] = 'Укажите статус заказа';
                } else {
                    $allowedTransitions = [
                        'new' => ['accepted', 'rejected', 'cancelled'],
                        'accepted' => ['preparing', 'cancelled'],
                        'preparing' => ['ready', 'cancelled'],
                        'ready' => ['picked_up', 'cancelled'],
                        'picked_up' => ['delivered'],
                    ];
                    if (!isset($allowedTransitions[$order->status])
                        || !in_array($data['status'], $allowedTransitions[$order->status], true)
                    ) {
                        $errors['status'][] = 'Недопустимый переход статуса';
                    } else {
                        $newStatus = $data['status'];
                    }
                }
            }

            $newCourierId = $order->courier_id;
            if (array_key_exists('courier_id', $data)) {
                if ($data['courier_id'] === null || $data['courier_id'] === '') {
                    $newCourierId = null;
                } elseif (filter_var($data['courier_id'], FILTER_VALIDATE_INT) === false) {
                    $errors['courier_id'][] = 'Некорректный курьер';
                } else {
                    $courier = User::findOne((int)$data['courier_id']);
                    if ($courier === null || $courier->role !== 'courier' || (int)$courier->is_blocked === 1) {
                        $errors['courier_id'][] = 'Курьер не найден или заблокирован';
                    } else {
                        $newCourierId = (int)$courier->id;
                    }
                }

                if ($newStatus !== 'ready') {
                    $errors['courier_id'][] = 'Курьер назначается только на заказ в статусе ready';
                }
            }

            if (!array_key_exists('status', $data) && !array_key_exists('courier_id', $data)) {
                $errors['status'][] = 'Укажите status или courier_id';
            }

            if ($newStatus === 'rejected' && array_key_exists('reason', $data)) {
                if (!is_string($data['reason'])) {
                    $errors['reason'][] = 'Причина должна быть строкой';
                } elseif (mb_strlen($data['reason']) > 500) {
                    $errors['reason'][] = 'Причина не должна превышать 500 символов';
                } else {
                    $data['reason'] = trim($data['reason']);
                }
            }

            if ($errors !== []) {
                return $this->validationErrors($errors);
            }

            $order->status = $newStatus;
            $order->courier_id = $newCourierId;
            if ($newStatus === 'rejected' && array_key_exists('reason', $data)) {
                $order->rejection_reason = $data['reason'] !== '' ? $data['reason'] : null;
            }

            if (!$order->validate()) {
                return $this->validation($order);
            }
            if (!$order->save(false)) {
                throw new \RuntimeException('Не удалось сохранить заказ');
            }

            $transaction->commit();
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), __METHOD__);
            return $this->error(500, 'Internal Server Error', []);
        } finally {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
        }

        return $this->send(200, ['data' => $order->toApiArray(true)]);
    }

    /**
     * DELETE /admin/orders/<id> — отмена заказа администратором.
     */
    public function actionDelete($id)
    {
        $denied = $this->checkRole(['admin']);
        if ($denied !== null) {
            return $denied;
        }

        $order = Order::findOne((int)$id);
        if ($order === null) {
            return $this->notFound('id', 'Заказ не найден');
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
