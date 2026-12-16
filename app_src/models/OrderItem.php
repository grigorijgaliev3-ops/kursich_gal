<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Позиция заказа с зафиксированными на момент оформления названием и ценой.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $menu_item_id
 * @property string $name
 * @property string $price
 * @property int $quantity
 */
class OrderItem extends ActiveRecord
{
    public static function tableName()
    {
        return 'order_items';
    }

    public function rules()
    {
        return [
            [['order_id', 'name', 'price', 'quantity'], 'required'],
            [['order_id', 'menu_item_id', 'quantity'], 'integer'],
            [['quantity'], 'integer', 'min' => 1],
            [['name'], 'string', 'max' => 150],
            [['price'], 'number', 'min' => 0],
        ];
    }

    public function fields()
    {
        return [
            'id' => function () {
                return (int)$this->id;
            },
            'menu_item_id' => function () {
                return $this->menu_item_id === null ? null : (int)$this->menu_item_id;
            },
            'name',
            'price' => function () {
                return (float)$this->price;
            },
            'quantity' => function () {
                return (int)$this->quantity;
            },
        ];
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}
