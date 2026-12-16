<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Ресторан.
 *
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string|null $description
 * @property string $address
 * @property string $phone
 * @property string $delivery_fee
 * @property string $min_order
 * @property int $is_open
 */
class Restaurant extends ActiveRecord
{
    public static function tableName()
    {
        return 'restaurants';
    }

    public function rules()
    {
        return [
            [['name', 'category', 'address', 'phone', 'delivery_fee', 'min_order', 'is_open'], 'required'],
            [['name'], 'string', 'max' => 150],
            [['category'], 'string', 'max' => 100],
            [['description'], 'string', 'max' => 1000],
            [['description'], 'default', 'value' => null],
            [['address'], 'string', 'min' => 10, 'max' => 255],
            [['phone'], 'string', 'max' => 50],
            [
                ['phone'], 'match',
                'pattern' => '/^\+[0-9]{10,49}$/',
                'message' => 'Не менее 10 цифр и знака «+»',
            ],
            [['phone'], 'unique', 'message' => 'Телефон уже используется'],
            [
                ['delivery_fee', 'min_order'], 'number', 'min' => 0,
                'tooSmall' => 'Значение должно быть не меньше 0',
            ],
            [['is_open'], 'boolean'],
            [['is_open'], 'default', 'value' => 1],
        ];
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['id'] = function () {
            return (int)$this->id;
        };
        $fields['delivery_fee'] = function () {
            return (float)$this->delivery_fee;
        };
        $fields['min_order'] = function () {
            return (float)$this->min_order;
        };
        $fields['is_open'] = function () {
            return (bool)$this->is_open;
        };

        return $fields;
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Название',
            'category' => 'Категория',
            'description' => 'Описание',
            'address' => 'Адрес',
            'phone' => 'Телефон',
            'delivery_fee' => 'Стоимость доставки',
            'min_order' => 'Минимальная сумма заказа',
            'is_open' => 'Открыт',
        ];
    }

    public function getMenuItems()
    {
        return $this->hasMany(MenuItem::class, ['restaurant_id' => 'id']);
    }

    public function getOrders()
    {
        return $this->hasMany(Order::class, ['restaurant_id' => 'id']);
    }
}
