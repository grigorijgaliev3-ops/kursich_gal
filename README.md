# REST API «Курьерская доставка еды»

Курсовой проект по теме «Разработка серверного приложения REST API “Курьерская доставка еды”».
Выполнил: **Галиев Г. Р.**

GitHub: <https://github.com/grigorijgaliev3-ops/kursich_gal>

## Документация

- [Пояснительная записка с руководством администратора](Пояснительная_записка_с_руководством_администратора_Галиев_2.docx)
  ([PDF](Пояснительная_записка_с_руководством_администратора_Галиев.pdf));
- [Техническое задание](ТЗ_Курьерская_доставка_еды_Галиев_исправленный.docx)
  ([PDF](ТЗ_Курьерская_доставка_еды_Галиев_исправленный.pdf)).

## Технологии

- **Yii2 2.0.53** (PHP 8.5, MariaDB 11.8);
- REST-слой: `yii\rest\Controller`, `yii\db\ActiveRecord`,
  `yii\filters\auth\HttpBearerAuth`, `yii\web\UrlManager`,
  `yii\web\UploadedFile`.

Приложение написано вручную на компонентах Yii2, без Gii-генерации CRUD:
REST-контроллеры и модели используют стандартные классы фреймворка, но
маршрутизация и действия описаны явно.

## Адрес развёрнутого приложения

- Сайт: <https://k-galiev.xn--80ahdri7a.site/>
- Базовый адрес API: `https://k-galiev.xn--80ahdri7a.site/api`
- API также доступен от корня домена: `https://k-galiev.xn--80ahdri7a.site/orders`
- Страница сервиса: <https://k-galiev.xn--80ahdri7a.site/>



## Тестовые учётные записи

| Роль | Телефон | Пароль | Примечание |
|---|---|---|---|
| Администратор | `+79000000001` | `Admin123!` | все заказы, рестораны, пользователи |
| Сотрудник ресторана | `+79000000002` | `Restaurant123!` | ресторан `id = 1` |
| Курьер | `+79000000003` | `Courier123!` | — |
| Курьер №2 | `+79000000005` | `Courier123!` | для проверки конфликта назначения |
| Клиент | `+79000000004` | `Client123!` | — |

В тестовой базе также есть заказы: `id = 1` (`new`), `id = 2` (`delivered`),
`id = 3` (`ready`, без курьера).

## Запуск запросов

1. Получить токен: `POST /login` с телефоном и паролем.
2. Передавать его в заголовке `Authorization: Bearer <token>`.
3. Для импорта в Postman используется файл
   `Курьерская_доставка_еды.postman_collection.json`. В коллекции есть запросы
   входа для всех ролей, которые автоматически сохраняют токены в переменные.
   Коллекция разбита на 12 папок по функциям (79 запросов) и запускается
   последовательно сверху вниз. Проверяются успешные сценарии, ошибки
   `400/401/403/404/422`, загрузка изображений, CORS и пагинация.

Автопрогон всей коллекции по HTTPS:

```bash
newman run "Курьерская_доставка_еды.postman_collection.json"
```

Для загрузки файлов в запросах используются `postman/test_upload.png` и
`postman/fake.jpg`; при ручном запуске в Postman выберите эти файлы в поле
`image`. Во время прогона создаются и удаляются временные пользователь,
ресторан и блюдо, а тестовые заказы остаются в базе.

Пример:

```http
POST /login
Content-Type: application/json

{
  "phone": "+79000000004",
  "password": "Client123!"
}
```

Ответ:

```json
{
  "data": {
    "token": "FqS7x..."
  }
}
```

## Формат ответов

Успешный ответ:

```json
{ "data": { "id": 1 } }
```

Список с пагинацией:

```json
{
  "data": [],
  "pagination": {
    "page": 1,
    "per_page": 20,
    "total": 57,
    "total_pages": 3
  }
}
```

Ошибка:

```json
{
  "error": {
    "code": 422,
    "message": "Validation error",
    "errors": {
      "phone": ["Номер телефона уже занят"]
    }
  }
}
```

## Основные методы

### Публичные и аутентификация

- `POST /register` — регистрация клиента, статус `204`
- `POST /login` — вход, возвращает `data.token`
- `GET /profile`, `PATCH /profile` — профиль клиента/пользователя

### Рестораны и меню

- `GET /restaurants` — поиск и фильтрация (`search`, `category`, `is_open`,
  `delivery_fee_from`, `delivery_fee_to`, `page`, `per_page`)
- `GET /restaurants/<id>`
- `GET /restaurants/<id>/menu`
- `POST /restaurants`, `PUT|PATCH /restaurants/<id>`, `DELETE /restaurants/<id>` — администратор
- `GET /restaurant/menu`, `POST /restaurant/menu`,
  `PUT|PATCH|DELETE /restaurant/menu/<id>` — сотрудник своего ресторана или администратор
- `POST /menu/upload` — загрузка изображения (`menu_item_id`, `image`;
  JPG/JPEG/PNG до 5 МБ), успешный ответ — `204`

### Клиент

- `GET /orders` — заказы клиента, фильтр `status`
- `POST /orders` — оформление заказа
- `GET /orders/<id>` — заказ с позициями, рестораном и курьером
- `PATCH /orders/<id>` — адрес/комментарий, только в статусе `new`
- `DELETE /orders/<id>` — отмена в статусах `new`, `accepted`, `preparing`, `ready`

Пример создания заказа:

```json
{
  "restaurant_id": 1,
  "items": [
    { "menu_item_id": 1, "quantity": 2 },
    { "menu_item_id": 3, "quantity": 1 }
  ],
  "address": "Санкт-Петербург, ул. Примерная, д. 1, кв. 10",
  "comment": "Позвонить у подъезда",
  "payment": "cash"
}
```

### Ресторан

- `GET /restaurant/orders` — заказы своего ресторана
- `PATCH /restaurant/orders/<id>` — статусы `accepted`, `preparing`, `ready`,
  `rejected` (в `rejected` можно передать `reason`)

### Курьер

- `GET /courier/orders/available` — готовые заказы без курьера
- `POST /courier/orders/<id>/accept` — принять заказ
- `PATCH /courier/orders/<id>` — `picked_up` или `delivered`
- `GET /courier/orders` — история доставок

### Администратор

- `GET /admin/orders` — все заказы, фильтры `status`, `client_id`,
  `restaurant_id`, `courier_id`, `date_from`, `date_to`, `page`, `per_page`
- `PATCH /admin/orders/<id>` — смена статуса и назначение/переназначение курьера
- `DELETE /admin/orders/<id>` — отмена активного заказа
- `GET /users`, `GET /users/<id>`, `PATCH /users/<id>`, `DELETE /users/<id>`

## Статусы заказа

```
new → accepted → preparing → ready → picked_up → delivered
  ├→ rejected
  └→ cancelled
```

Курьер принимает только `ready` и только заказ без курьера. Назначить курьера
через администратора можно только для заказа в статусе `ready`. Принятие заказа
курьером и назначение курьера администратором выполняются с блокировкой строки
заказа (`SELECT ... FOR UPDATE`), чтобы исключить одновременное назначение двух
курьеров.

## Структура проекта

```
app_src/
├── api/                  # фронт-контроллер и .htaccess
├── config/               # web.php, db.example.php, params.php
├── controllers/          # REST-контроллеры по ролям
├── models/               # User, Restaurant, MenuItem, Order, OrderItem
├── views/site/           # стартовая страница
├── doc/schema.sql        # схема и демонстрационные данные
├── assets/upload/        # загруженные изображения блюд
├── runtime/              # логи и кэш Yii2
└── .htaccess             # маршрутизация /api и корня
```

База данных: MariaDB, `galiev_food_delivery`. Схема и демонстрационные данные —
в `app_src/doc/schema.sql`. Пароли хранятся в виде bcrypt-хэшей. После входа токен
создаётся заново и хранится в БД; в ответах пользователей `password_hash` и
`token` не выводятся.

Каталог `vendor` в репозиторий не включён: зависимости Yii2
устанавливаются командой `composer install`. На хостинге он уже развёрнут.

## Развёртывание из репозитория

1. Скопировать `app_src/config/db.example.php` в `app_src/config/db.php` и указать
   параметры MariaDB.
2. Импортировать `app_src/doc/schema.sql` в MariaDB — файл создаёт базу
   `galiev_food_delivery`, таблицы и демонстрационные данные.
3. Выполнить `composer install` в каталоге `app_src`.
4. Разместить содержимое `app_src` в `public_html` веб-сервера, сохранив
   `.htaccess`, `api/.htaccess` и структуру каталогов.

Рабочий файл `app_src/config/db.php` с паролем от базы в репозиторий не входит.

## Что проверено

- регистрация и вход всех ролей;
- публичный каталог ресторанов, поиск и фильтры;
- создание заказа, расчёт стоимости с учётом доставки, снимок названия и цены позиций;
- ограничения переходов статусов и назначения курьера;
- полный жизненный цикл заказа: создание → принятие → приготовление → готовность →
  доставка;
- разграничение ролей, включая запрет доступа к чужим заказам;
- CRUD ресторанов, блюд и пользователей;
- загрузка изображений JPG/PNG, проверка размера, удаление файла при удалении блюда;
- пагинация, CORS и единый формат ошибок;
- недоступность служебных файлов (`vendor`, `config`, `runtime`) через HTTP.
- полная Postman-коллекция: 79 запросов, 96 проверок, прогон через Newman по
  HTTPS без ошибок.
