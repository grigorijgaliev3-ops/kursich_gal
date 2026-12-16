<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Заказ.
 *
 * @property int $id
 * @property int $client_id
 * @property int $restaurant_id
 * @property int|null $courier_id
 * @property string $status
 * @property string $address
 * @property string|null $comment
 * @property string $payment
 * @property string $total_price
 * @property string|null $rejection_reason
 */
class Order extends ActiveRecord
{
    public static function tableName()
    {
        return 'orders';
    }

    public function rules()
    {
        return [
            [['client_id', 'restaurant_id', 'status', 'address', 'payment', 'total_price'], 'required'],
            [['client_id', 'restaurant_id', 'courier_id'], 'integer'],
            [
                ['status'], 'in',
                'range' => ['new', 'accepted', 'preparing', 'ready', 'picked_up', 'delivered', 'rejected', 'cancelled'],
                'strict' => true,
            ],
            [['status'], 'default', 'value' => 'new'],
            [['address'], 'string', 'min' => 10, 'max' => 255],
            [['comment', 'rejection_reason'], 'string', 'max' => 500],
            [['comment', 'rejection_reason'], 'default', 'value' => null],
            [['payment'], 'in', 'range' => ['cash', 'card'], 'strict' => true],
            [['total_price'], 'number', 'min' => 0],
            [
                ['restaurant_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Restaurant::class,
                'targetAttribute' => ['restaurant_id' => 'id'],
            ],
            [
                ['client_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['client_id' => 'id'],
            ],
        ];
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['id'] = function () {
            return (int)$this->id;
        };
        $fields['client_id'] = function () {
            return (int)$this->client_id;
        };
        $fields['restaurant_id'] = function () {
            return (int)$this->restaurant_id;
        };
        $fields['courier_id'] = function () {
            return $this->courier_id === null ? null : (int)$this->courier_id;
        };
        $fields['total_price'] = function () {
            return (float)$this->total_price;
        };

        return $fields;
    }

    public function extraFields()
    {
        return [
            'items' => function () {
                return $this->items;
            },
            'restaurant' => function () {
                return $this->restaurant;
            },
        ];
    }

    public function getClient()
    {
        return $this->hasOne(User::class, ['id' => 'client_id']);
    }

    public function getRestaurant()
    {
        return $this->hasOne(Restaurant::class, ['id' => 'restaurant_id']);
    }

    public function getCourier()
    {
        return $this->hasOne(User::class, ['id' => 'courier_id']);
    }

    public function getItems()
    {
        return $this->hasMany(OrderItem::class, ['order_id' => 'id'])->orderBy(['id' => SORT_ASC]);
    }

    /**
     * Представление заказа для API.
     */
    public function toApiArray($withCourier = false)
    {
        $data = $this->toArray([], ['items', 'restaurant']);
        if ($withCourier) {
            $data['courier'] = $this->courier ? $this->courier->toArray() : null;
        }
        return $data;
    }
}
