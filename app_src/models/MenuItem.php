<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Блюдо меню.
 *
 * @property int $id
 * @property int $restaurant_id
 * @property string $name
 * @property string|null $description
 * @property string|null $category
 * @property string $price
 * @property int $is_available
 * @property string|null $image_path
 */
class MenuItem extends ActiveRecord
{
    public static function tableName()
    {
        return 'menu_items';
    }

    public function rules()
    {
        return [
            [['restaurant_id', 'name', 'price', 'is_available'], 'required'],
            [['restaurant_id'], 'integer'],
            [
                ['restaurant_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Restaurant::class,
                'targetAttribute' => ['restaurant_id' => 'id'],
                'message' => 'Ресторан не найден',
            ],
            [['name'], 'string', 'max' => 150],
            [['description'], 'string', 'max' => 1000],
            [['description'], 'default', 'value' => null],
            [['category'], 'string', 'max' => 100],
            [['category'], 'default', 'value' => null],
            [
                ['price'], 'number', 'min' => 0,
                'tooSmall' => 'Значение должно быть не меньше 0',
            ],
            [['is_available'], 'boolean'],
            [['is_available'], 'default', 'value' => 1],
        ];
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['id'] = function () {
            return (int)$this->id;
        };
        $fields['restaurant_id'] = function () {
            return (int)$this->restaurant_id;
        };
        $fields['price'] = function () {
            return (float)$this->price;
        };
        $fields['is_available'] = function () {
            return (bool)$this->is_available;
        };

        return $fields;
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'restaurant_id' => 'Ресторан',
            'name' => 'Название',
            'description' => 'Описание',
            'category' => 'Категория',
            'price' => 'Цена',
            'is_available' => 'Доступно',
            'image_path' => 'Изображение',
        ];
    }

    public function getRestaurant()
    {
        return $this->hasOne(Restaurant::class, ['id' => 'restaurant_id']);
    }
}
