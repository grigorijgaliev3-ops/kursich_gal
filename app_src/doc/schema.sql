-- Дамп базы данных курсового проекта «Курьерская доставка еды»
-- СУБД: MariaDB, имя БД: galiev_food_delivery
-- Демонстрационные данные; пароли хранятся в виде bcrypt-хэшей
CREATE DATABASE IF NOT EXISTS `galiev_food_delivery` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `galiev_food_delivery`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS restaurants;

CREATE TABLE restaurants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    delivery_fee DECIMAL(10, 2) NOT NULL DEFAULT 0,
    min_order DECIMAL(10, 2) NOT NULL DEFAULT 0,
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_restaurants_phone (phone),
    KEY idx_restaurants_category (category),
    KEY idx_restaurants_open (is_open)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(150) NOT NULL,
    last_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    address VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('client', 'restaurant', 'courier', 'admin') NOT NULL DEFAULT 'client',
    restaurant_id INT UNSIGNED NULL,
    is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    token VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_phone (phone),
    KEY idx_users_token (token),
    KEY idx_users_role (role),
    CONSTRAINT fk_users_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menu_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    category VARCHAR(100) NULL,
    price DECIMAL(10, 2) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    image_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_menu_restaurant (restaurant_id),
    KEY idx_menu_category (category),
    CONSTRAINT fk_menu_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    client_id INT UNSIGNED NOT NULL,
    restaurant_id INT UNSIGNED NOT NULL,
    courier_id INT UNSIGNED NULL,
    status ENUM('new', 'accepted', 'preparing', 'ready', 'picked_up', 'delivered', 'rejected', 'cancelled')
        NOT NULL DEFAULT 'new',
    address VARCHAR(255) NOT NULL,
    comment VARCHAR(500) NULL,
    payment ENUM('cash', 'card') NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    rejection_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_client (client_id),
    KEY idx_orders_restaurant (restaurant_id),
    KEY idx_orders_courier (courier_id),
    KEY idx_orders_status (status),
    CONSTRAINT fk_orders_client FOREIGN KEY (client_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_orders_restaurant FOREIGN KEY (restaurant_id)
        REFERENCES restaurants (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_orders_courier FOREIGN KEY (courier_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_menu (menu_item_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_menu FOREIGN KEY (menu_item_id)
        REFERENCES menu_items (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO restaurants (id, name, category, description, address, phone, delivery_fee, min_order, is_open) VALUES
(1, 'Пиццерия «Палермо»', 'Пицца', 'Неаполитанская пицца на тонком тесте и салаты.', 'Санкт-Петербург, Невский пр., д. 10', '+78121112233', 150.00, 500.00, 1),
(2, 'Суши-бар «Токио»', 'Суши', 'Роллы, суши и горячие блюда японской кухни.', 'Санкт-Петербург, ул. Садовая, д. 25', '+78122223344', 200.00, 700.00, 1),
(3, 'Бургерная «Фабрика»', 'Бургеры', 'Бургеры, картофель фри и домашние лимонады.', 'Санкт-Петербург, Лиговский пр., д. 50', '+78123334455', 100.00, 400.00, 1);

INSERT INTO users (id, first_name, last_name, phone, address, password_hash, role, restaurant_id, is_blocked, token) VALUES
(1, 'Администратор', 'Сервиса', '+79000000001', 'Санкт-Петербург, ул. Административная, д. 1', '$2y$10$G.OYpnrpXxlkxrKgUigLfOyPpCibzc1K91nc3cHftnD9CSEdcXd6q', 'admin', NULL, 0, NULL),
(2, 'Мария', 'Иванова', '+79000000002', 'Санкт-Петербург, ул. Примерная, д. 2', '$2y$10$AMSKmhGZqc.Lr9QVYE.fvej6Ty4wyfn2hcOAPytcukRw8NicUTlTi', 'restaurant', 1, 0, NULL),
(3, 'Алексей', 'Курьеров', '+79000000003', 'Санкт-Петербург, ул. Курьерская, д. 3', '$2y$10$ubsdfyhMnBkYtB4y/qgU4eFGE00U6BYcKZOrrs4xqM7K6OdmiebOS', 'courier', NULL, 0, NULL),
(4, 'Иван', 'Петров', '+79000000004', 'Санкт-Петербург, ул. Примерная, д. 1, кв. 10', '$2y$10$lloL00nAb45VpOL/4W9lAejChDAS.QjA8QvqvvdZqdoL6lqhSBQdm', 'client', NULL, 0, NULL),
(5, 'Дмитрий', 'Смирнов', '+79000000005', 'Санкт-Петербург, ул. Доставки, д. 4', '$2y$10$ubsdfyhMnBkYtB4y/qgU4eFGE00U6BYcKZOrrs4xqM7K6OdmiebOS', 'courier', NULL, 0, NULL);

INSERT INTO menu_items (id, restaurant_id, name, description, category, price, is_available, image_path) VALUES
(1, 1, 'Пицца «Маргарита»', 'Томаты, моцарелла, базилик.', 'Пицца', 590.00, 1, NULL),
(2, 1, 'Пицца «Пепперони»', 'Пепперони, моцарелла, томатный соус.', 'Пицца', 690.00, 1, NULL),
(3, 1, 'Салат «Цезарь»', 'Курица, салат романо, пармезан, соус.', 'Салаты', 199.00, 1, NULL),
(4, 1, 'Напиток «Кола»', 'Газированный напиток, 0,5 л.', 'Напитки', 99.00, 1, NULL),
(5, 2, 'Ролл «Филадельфия»', 'Лосось, сливочный сыр, огурец.', 'Роллы', 650.00, 1, NULL),
(6, 2, 'Ролл «Калифорния»', 'Краб, авокадо, огурец, тобико.', 'Роллы', 590.00, 1, NULL),
(7, 2, 'Суп «Мисо»', 'Мисо-паста, тофу, водоросли вакаме.', 'Супы', 250.00, 1, NULL),
(8, 2, 'Зелёный чай', 'Чай с жасмином, 0,5 л.', 'Напитки', 120.00, 1, NULL),
(9, 3, 'Бургер «Классический»', 'Говяжья котлета, салат, томат, соус.', 'Бургеры', 450.00, 1, NULL),
(10, 3, 'Бургер «Чизбургер»', 'Говяжья котлета, сыр чеддер, салат, томат.', 'Бургеры', 490.00, 1, NULL),
(11, 3, 'Картофель фри', 'Картофель с морской солью.', 'Картофель', 180.00, 1, NULL),
(12, 3, 'Лимонад', 'Домашний лимонад, 0,5 л.', 'Напитки', 150.00, 1, NULL);

INSERT INTO orders (id, client_id, restaurant_id, courier_id, status, address, comment, payment, total_price, rejection_reason) VALUES
(1, 4, 1, NULL, 'new', 'Санкт-Петербург, ул. Примерная, д. 1, кв. 10', 'Позвонить у подъезда', 'cash', 1529.00, NULL),
(2, 4, 2, 3, 'delivered', 'Санкт-Петербург, ул. Примерная, д. 1, кв. 10', NULL, 'card', 1100.00, NULL),
(3, 4, 3, NULL, 'ready', 'Санкт-Петербург, ул. Примерная, д. 1, кв. 10', NULL, 'cash', 730.00, NULL);

INSERT INTO order_items (order_id, menu_item_id, name, price, quantity) VALUES
(1, 1, 'Пицца «Маргарита»', 590.00, 2),
(1, 3, 'Салат «Цезарь»', 199.00, 1),
(2, 5, 'Ролл «Филадельфия»', 650.00, 1),
(2, 7, 'Суп «Мисо»', 250.00, 1),
(3, 9, 'Бургер «Классический»', 450.00, 1),
(3, 11, 'Картофель фри', 180.00, 1);
