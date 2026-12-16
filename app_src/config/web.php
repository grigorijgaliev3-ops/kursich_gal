<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'food-delivery-api',
    'name' => 'REST API «Курьерская доставка еды»',
    'language' => 'ru-RU',
    'timeZone' => 'Europe/Moscow',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'defaultRoute' => 'site/index',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'kurier-food-delivery-api-2026-kj7Xp3mQ9vR4sT1nB',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableSession' => false,
            'enableAutoLogin' => false,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'on beforeSend' => function ($event) {
                $response = $event->sender;
                $status = (int)$response->statusCode;
                $data = $response->data;
                $alreadyFormatted = is_array($data) && isset($data['error']);

                if ($status === 401 && !$alreadyFormatted) {
                    $response->data = [
                        'error' => [
                            'code' => 401,
                            'message' => 'Unauthorized',
                            'errors' => (object)[],
                        ],
                    ];
                } elseif (in_array($status, [400, 403, 404, 500], true) && !$alreadyFormatted) {
                    $messages = [
                        400 => 'Bad Request',
                        403 => 'Forbidden',
                        404 => 'Not Found',
                        500 => 'Internal Server Error',
                    ];
                    $response->format = yii\web\Response::FORMAT_JSON;
                    $response->data = [
                        'error' => [
                            'code' => $status,
                            'message' => $messages[$status],
                            'errors' => (object)[],
                        ],
                    ];
                }
            },
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'enableStrictParsing' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'site/index',

                'POST register' => 'user/register',
                'POST login' => 'user/login',
                'GET profile' => 'user/profile',
                'PATCH profile' => 'user/update-profile',
                'PUT profile' => 'user/update-profile',

                'GET restaurants' => 'restaurant/index',
                'GET restaurants/<id:\d+>' => 'restaurant/view',
                'GET restaurants/<id:\d+>/menu' => 'restaurant/menu',
                'POST restaurants' => 'restaurant/create',
                'PUT restaurants/<id:\d+>' => 'restaurant/update',
                'PATCH restaurants/<id:\d+>' => 'restaurant/update',
                'DELETE restaurants/<id:\d+>' => 'restaurant/delete',

                'GET restaurant/orders' => 'restaurant-order/index',
                'PATCH restaurant/orders/<id:\d+>' => 'restaurant-order/update',
                'PUT restaurant/orders/<id:\d+>' => 'restaurant-order/update',
                'GET restaurant/menu' => 'menu/index',
                'POST restaurant/menu' => 'menu/create',
                'PUT restaurant/menu/<id:\d+>' => 'menu/update',
                'PATCH restaurant/menu/<id:\d+>' => 'menu/update',
                'DELETE restaurant/menu/<id:\d+>' => 'menu/delete',
                'POST menu/upload' => 'menu/upload',

                'GET orders' => 'order/index',
                'POST orders' => 'order/create',
                'GET orders/<id:\d+>' => 'order/view',
                'PATCH orders/<id:\d+>' => 'order/update',
                'PUT orders/<id:\d+>' => 'order/update',
                'DELETE orders/<id:\d+>' => 'order/delete',

                'GET courier/orders/available' => 'courier/available',
                'GET courier/orders' => 'courier/index',
                'POST courier/orders/<id:\d+>/accept' => 'courier/accept',
                'PATCH courier/orders/<id:\d+>' => 'courier/update',
                'PUT courier/orders/<id:\d+>' => 'courier/update',

                'GET admin/orders' => 'admin-order/index',
                'PATCH admin/orders/<id:\d+>' => 'admin-order/update',
                'PUT admin/orders/<id:\d+>' => 'admin-order/update',
                'DELETE admin/orders/<id:\d+>' => 'admin-order/delete',

                'GET users' => 'user/index',
                'GET users/<id:\d+>' => 'user/view',
                'PATCH users/<id:\d+>' => 'user/update',
                'PUT users/<id:\d+>' => 'user/update',
                'DELETE users/<id:\d+>' => 'user/delete',
            ],
        ],
    ],
    'params' => $params,
];

return $config;
