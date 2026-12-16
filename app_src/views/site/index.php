<?php

/** @var string $title */
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>REST API «<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>»</title>
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --ink: #1b2430;
            --muted: #5f6b7a;
            --accent: #1f7a5c;
            --accent-soft: #e8f5ef;
            --border: #dfe6ee;
            --code: #f1f4f8;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.55;
        }
        .wrap {
            max-width: 1080px;
            margin: 0 auto;
            padding: 36px 20px 60px;
        }
        .hero {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 32px 34px;
            box-shadow: 0 18px 50px rgba(24, 39, 58, .07);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 13px;
            font-weight: 600;
        }
        .badge::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
        }
        h1 {
            margin: 18px 0 8px;
            font-size: 32px;
            line-height: 1.2;
        }
        .lead {
            margin: 0;
            color: var(--muted);
            font-size: 17px;
        }
        .grid {
            margin-top: 22px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 22px;
        }
        .card h2 {
            margin: 0 0 10px;
            font-size: 17px;
        }
        .card p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }
        ul {
            margin: 10px 0 0;
            padding-left: 20px;
            color: var(--muted);
            font-size: 14px;
        }
        code {
            background: var(--code);
            padding: 2px 6px;
            border-radius: 5px;
            color: #24364b;
            font-size: 13px;
        }
        a { color: var(--accent); }
        footer {
            margin-top: 24px;
            color: #7a8796;
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="wrap">
    <section class="hero">
        <span class="badge">API работает</span>
        <h1>REST API «<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>»</h1>
        <p class="lead">
            Серверное приложение для заказа еды: рестораны и меню, заказы, ресторан, курьер
            и администратор. Обмен данными — JSON, авторизация — Bearer-токен.
        </p>
    </section>

    <div class="grid">
        <section class="card">
            <h2>Публичные методы</h2>
            <ul>
                <li><code>POST /register</code> — регистрация клиента</li>
                <li><code>POST /login</code> — получение токена</li>
                <li><code>GET /restaurants</code> — поиск ресторанов</li>
                <li><code>GET /restaurants/{id}/menu</code> — меню</li>
            </ul>
        </section>
        <section class="card">
            <h2>Клиент</h2>
            <ul>
                <li><code>GET /orders</code> — мои заказы</li>
                <li><code>POST /orders</code> — оформить заказ</li>
                <li><code>GET /orders/{id}</code> — статус заказа</li>
                <li><code>PATCH /profile</code> — личные данные</li>
            </ul>
        </section>
        <section class="card">
            <h2>Ресторан и курьер</h2>
            <ul>
                <li><code>GET /restaurant/orders</code> — заказы ресторана</li>
                <li><code>PATCH /restaurant/menu/{id}</code> — меню</li>
                <li><code>GET /courier/orders/available</code> — доступные доставки</li>
                <li><code>PATCH /courier/orders/{id}</code> — статус доставки</li>
            </ul>
        </section>
        <section class="card">
            <h2>Администратор</h2>
            <ul>
                <li><code>GET /admin/orders</code> — все заказы</li>
                <li><code>PATCH /admin/orders/{id}</code> — статус и курьер</li>
                <li><code>POST /restaurants</code> — рестораны</li>
                <li><code>GET /users</code> — учётные записи</li>
            </ul>
        </section>
    </div>

    <footer>
        Защищённые методы требуют заголовок <code>Authorization: Bearer &lt;token&gt;</code>.
        Тестовые учётные записи и Postman-коллекция — в документации проекта.
    </footer>
</div>
</body>
</html>
