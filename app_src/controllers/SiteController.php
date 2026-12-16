<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    /**
     * Корневая страница сервиса. Сам API находится по адресам /api/... и /...
     */
    public function actionIndex()
    {
        Yii::$app->response->format = Response::FORMAT_HTML;

        return $this->renderPartial('index', [
            'title' => Yii::$app->params['apiTitle'],
            'version' => Yii::$app->params['apiVersion'],
        ]);
    }
}
