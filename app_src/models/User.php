<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Пользователь API (клиент, сотрудник ресторана, курьер или администратор).
 *
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $phone
 * @property string $address
 * @property string $password_hash
 * @property string $role
 * @property int|null $restaurant_id
 * @property int $is_blocked
 * @property string|null $token
 * @property string $created_at
 * @property string $updated_at
 */
class User extends ActiveRecord implements IdentityInterface
{
    /** Пароль передаётся только в запросах регистрации и не хранится в БД. */
    public $password;

    public static function tableName()
    {
        return 'users';
    }

    public function rules()
    {
        return [
            // Пароль проверяется только при регистрации (сценарий register).
            [['password'], 'required', 'on' => 'register', 'message' => 'Поле «Пароль» обязательно.'],
            [
                ['password'], 'string', 'min' => 6, 'max' => 250, 'on' => 'register',
                'tooShort' => 'Не менее 6 символов, цифры и латинские буквы',
                'tooLong' => 'Не более 250 символов',
            ],
            [
                ['password'], 'match',
                'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/',
                'message' => 'Не менее 6 символов, цифры и латинские буквы',
                'on' => 'register',
            ],
            [['password'], 'safe', 'on' => 'register'],

            [['first_name', 'last_name', 'phone', 'address'], 'required', 'message' => 'Поле «{attribute}» обязательно.'],
            [['first_name', 'last_name'], 'string', 'max' => 150],
            [
                ['first_name', 'last_name'], 'match',
                'pattern' => '/^[A-Za-zА-Яа-яЁё]+$/u',
                'message' => 'Допустимы только латинские или кириллические буквы',
            ],
            [['phone'], 'string', 'max' => 50],
            [
                ['phone'], 'match',
                'pattern' => '/^\+[0-9]{10,49}$/',
                'message' => 'Не менее 10 цифр и знака «+»',
            ],
            [['phone'], 'unique', 'message' => 'Номер телефона уже занят'],
            [['address'], 'string', 'min' => 10, 'max' => 255],

            [['role'], 'default', 'value' => 'client'],
            [
                ['role'], 'in',
                'range' => ['client', 'restaurant', 'courier', 'admin'],
                'strict' => true,
                'message' => 'Недопустимая роль',
            ],
            [['restaurant_id'], 'integer'],
            [
                ['restaurant_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Restaurant::class,
                'targetAttribute' => ['restaurant_id' => 'id'],
                'message' => 'Ресторан не найден',
            ],
            [['is_blocked'], 'default', 'value' => 0],
            [['is_blocked'], 'boolean'],
            [['token'], 'string', 'max' => 255],
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($this->scenario === 'register' && is_string($this->password) && $this->password !== '') {
            $this->password_hash = Yii::$app->getSecurity()->generatePasswordHash($this->password);
        }

        return true;
    }

    public function fields()
    {
        $fields = parent::fields();
        unset($fields['password_hash'], $fields['token']);

        $fields['id'] = function () {
            return (int)$this->id;
        };
        $fields['restaurant_id'] = function () {
            return $this->restaurant_id === null ? null : (int)$this->restaurant_id;
        };
        $fields['is_blocked'] = function () {
            return (int)$this->is_blocked;
        };

        return $fields;
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'first_name' => 'Имя',
            'last_name' => 'Фамилия',
            'phone' => 'Телефон',
            'address' => 'Адрес доставки',
            'password' => 'Пароль',
            'role' => 'Роль',
            'restaurant_id' => 'Ресторан',
            'is_blocked' => 'Блокировка',
        ];
    }

    public function getRestaurant()
    {
        return $this->hasOne(Restaurant::class, ['id' => 'restaurant_id']);
    }

    public function getClientOrders()
    {
        return $this->hasMany(Order::class, ['client_id' => 'id']);
    }

    public function getCourierOrders()
    {
        return $this->hasMany(Order::class, ['courier_id' => 'id']);
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isRestaurant()
    {
        return $this->role === 'restaurant';
    }

    public function isCourier()
    {
        return $this->role === 'courier';
    }

    public function isClient()
    {
        return $this->role === 'client';
    }

    public function validatePassword($password)
    {
        return Yii::$app->getSecurity()->validatePassword($password, $this->password_hash);
    }

    public static function findByPhone($phone)
    {
        return static::findOne(['phone' => $phone]);
    }

    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        if ($token === null || $token === '') {
            return null;
        }

        return static::find()
            ->where(['token' => $token, 'is_blocked' => 0])
            ->one();
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return null;
    }

    public function validateAuthKey($authKey)
    {
        return false;
    }
}
