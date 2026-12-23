-- Stari Jasen | MySQL / MariaDB

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS stari_jasen_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stari_jasen_demo;
CREATE TABLE IF NOT EXISTS menu_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,description VARCHAR(500) DEFAULT '',price DECIMAL(10,2) NOT NULL DEFAULT 0,category ENUM('Predjela','Čorbe i kuvana jela','Glavna jela','Deserti','Pića','Salate') NOT NULL,image_url VARCHAR(1000) DEFAULT NULL,available TINYINT(1) NOT NULL DEFAULT 1,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reservations (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,email VARCHAR(150) NOT NULL,phone VARCHAR(30) NOT NULL,reservation_date DATE NOT NULL,reservation_time TIME NOT NULL,guests TINYINT UNSIGNED NOT NULL,notes VARCHAR(1000) DEFAULT '',status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_reservation_date(reservation_date,reservation_time)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admins (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(60) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

ALTER TABLE menu_items
    MODIFY COLUMN category ENUM('Predjela','Čorbe i kuvana jela','Glavna jela','Deserti','Pića','Salate') NOT NULL;

UPDATE menu_items
SET category = 'Salate'
WHERE name = 'Srpska salata' AND category = 'Predjela';

CREATE TABLE IF NOT EXISTS guest_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS restaurant_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guest_id INT UNSIGNED NOT NULL,
    status ENUM('pending','confirmed','preparing','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submission_token CHAR(32) NOT NULL,
    UNIQUE KEY guest_submission (guest_id, submission_token),
    FOREIGN KEY (guest_id) REFERENCES guest_accounts(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS restaurant_order_items (
    order_id INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (order_id, menu_item_id),
    FOREIGN KEY (order_id) REFERENCES restaurant_orders(id),
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

UPDATE menu_items
SET name = 'Domaća juneća supa'
WHERE name = 'Domaća goveđa čorba'
  AND NOT EXISTS (
      SELECT 1 FROM (SELECT name FROM menu_items) AS existing
      WHERE existing.name = 'Domaća juneća supa'
  );

-- Dodaj stavke koje još ne postoje. Postojeće cene i opisi se čuvaju.
INSERT INTO menu_items (name, description, price, category, image_url, available)
SELECT seed.name, seed.description, seed.price, seed.category, seed.image_url, seed.available
FROM (
    SELECT 'Domaća proja' AS name, 'Topla proja po domaćem receptu, uz kajmak.' AS description, 420 AS price, 'Predjela' AS category, 'https://lepotesrbije.alo.rs/upload/thumb/0/0/3/90765/135536_shutterstock-570457096_orig.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Domaća juneća supa' AS name, 'Bistra juneća supa sa rezancima, šargarepom i peršunom.' AS description, 490 AS price, 'Čorbe i kuvana jela' AS category, 'https://sire-media-24k.techops.disn.io/24k_rs/recipe-image/251327.640x640.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Jasenova plata' AS name, 'Mešano meso sa roštilja, luk, urnebes i domaći prilozi.' AS description, 1890 AS price, 'Glavna jela' AS category, 'https://imageproxy.wolt.com/assets/69a5a9d77d25f60394a09313' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Sarma' AS name, 'Kupus punjen mesom i pirinčem, krčkan po tradicionalnom receptu.' AS description, 790 AS price, 'Čorbe i kuvana jela' AS category, 'https://www.mojrecept.rs/sites/default/files/srh_recipes/af10d4b665775118b3d882749599eced.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Karađorđeva šnicla' AS name, 'Hrskava šnicla punjena kajmakom, uz prilog po izboru. Foto: Vacant0, Wikimedia Commons (CC BY 4.0).' AS description, 1190 AS price, 'Glavna jela' AS category, 'https://upload.wikimedia.org/wikipedia/commons/b/ba/Kara%C4%91or%C4%91eva_%C5%A1nicla.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Domaća pita sa jabukama' AS name, 'Mirisna pita sa jabukama i cimetom. Foto: ZhengZhou, Wikimedia Commons (CC BY-SA 4.0).' AS description, 390 AS price, 'Deserti' AS category, 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d7/Apple_Strudel.png/960px-Apple_Strudel.png' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Domaća limunada' AS name, 'Sveže ceđena limunada, poslužena rashlađena.' AS description, 290 AS price, 'Pića' AS category, 'https://snapcalorie-webflow-website.s3.us-east-2.amazonaws.com/media/food_pics_v2/medium/lemonade_with_mint.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Uštipci sa kajmakom' AS name, 'Topli domaći uštipci uz kajmak i ajvar.' AS description, 520 AS price, 'Predjela' AS category, 'https://www.novosti.rs/data/images/2026-05-19/702945_1e88b6a0-249c-4909-9485-0ce3f9f4b3dc_f.jpg' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Srpska salata' AS name, 'Paradajz, krastavac, paprika i crni luk.' AS description, 380 AS price, 'Salate' AS category, 'https://cdn.tasteatlas.com/images/dishes/59713a9ad98b4ccf9f2188d77d94a481.jpg?mw=1300' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Prebranac' AS name, 'Pasulj zapečen sa crnim lukom i alevom paprikom.' AS description, 690 AS price, 'Čorbe i kuvana jela' AS category, 'https://bella.k1info.rs/data/images/2024-12-18/116058_shutterstock-1176743125-1_orig.jpg?t=1767354035' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Ćevapi u lepinji' AS name, 'Ćevapi sa roštilja u toploj lepinji, uz seckani luk i kajmak.' AS description, 960 AS price, 'Glavna jela' AS category, 'https://imageproxy.wolt.com/assets/691f25bf1a740099d24af9b7' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Svinjska rebarca' AS name, 'Sporo pečena rebarca uz pečeni krompir i kupus salatu.' AS description, 1390 AS price, 'Glavna jela' AS category, 'https://www.delumani.de/cdn/shop/articles/costite_de_porc_3_2c55e85b-71fe-4cb2-9918-44e72afc3b37_600x600_crop_center.jpg?v=1770631668' AS image_url, 1 AS available
    UNION ALL
    SELECT 'Palačinke sa džemom od šljiva' AS name, 'Dve tople palačinke sa domaćim džemom od šljiva.' AS description, 430 AS price, 'Deserti' AS category, 'https://michelswelt.blog/wp-content/uploads/2025/10/9246f-palatschinken-mit-pflaumenmus.webp?crop=1&h=900&w=1200' AS image_url, 1 AS available
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM menu_items AS current_menu WHERE current_menu.name = seed.name);

SET @role_ddl = IF(EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admins' AND COLUMN_NAME = 'role'), 'SELECT 1', 'ALTER TABLE admins ADD COLUMN role ENUM(''admin'',''waiter'',''cook'') NOT NULL DEFAULT ''admin''');
PREPARE role_migration FROM @role_ddl;
EXECUTE role_migration;
DEALLOCATE PREPARE role_migration;

ALTER TABLE restaurant_orders MODIFY status ENUM('pending','confirmed','preparing','completed','cancelled','ready') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS restaurant_invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    total DECIMAL(14,2) NOT NULL,
    issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    issued_by INT UNSIGNED NOT NULL,
    payment_method ENUM('cash','card') DEFAULT NULL,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    paid_by INT UNSIGNED DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES restaurant_orders(id),
    FOREIGN KEY (issued_by) REFERENCES admins(id),
    FOREIGN KEY (paid_by) REFERENCES admins(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS restaurant_complaints (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guest_id INT UNSIGNED NOT NULL,
    description VARCHAR(1500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    response VARCHAR(1500) DEFAULT NULL,
    answered_at TIMESTAMP NULL DEFAULT NULL,
    answered_by INT UNSIGNED DEFAULT NULL,
    FOREIGN KEY (guest_id) REFERENCES guest_accounts(id),
    FOREIGN KEY (answered_by) REFERENCES admins(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO admins (username, password_hash, role) VALUES ('admin', '$2y$12$vB3cOGhhfgAjXqGznlo28uhQlxkA/OxqaKgiyPpLXCDhC6rmB2hcu', 'admin');

INSERT IGNORE INTO admins (username, password_hash, role) VALUES ('konobar', '$2y$12$4Rz3dNNR6PTswWgTu6PwUOOgvXA/lHAE.lt7sjjaDGIfHW/xIAl.S', 'waiter');

INSERT IGNORE INTO admins (username, password_hash, role) VALUES ('kuvar', '$2y$12$qXxiU29T70OHCqVqh.GNlOowJRwV/kTc/Q4egJssbaLzJV.Fe5dDa', 'cook');

INSERT IGNORE INTO guest_accounts (name, email, password_hash) VALUES ('Demo gost', 'gost@demo.test', '$2y$12$Fm/5HmRKIF66vQQfC7cbpevxP/3zNmsCydIvrPkF/0J3XCzv58m/e');

CREATE TABLE IF NOT EXISTS menu_proposals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) DEFAULT '',
  category ENUM('Predjela','Čorbe i kuvana jela','Glavna jela','Deserti','Pića','Salate') NOT NULL,
  image_url VARCHAR(1000) DEFAULT NULL,
  proposed_by INT UNSIGNED NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  decided_by INT UNSIGNED NULL,
  decided_at TIMESTAMP NULL DEFAULT NULL,
  approved_menu_id INT UNSIGNED NULL,
  FOREIGN KEY (proposed_by) REFERENCES admins(id),
  FOREIGN KEY (decided_by) REFERENCES admins(id),
  FOREIGN KEY (approved_menu_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS restaurant_payment_requests (
  invoice_id INT UNSIGNED PRIMARY KEY,
  method ENUM('cash','card') NOT NULL,
  requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (invoice_id) REFERENCES restaurant_invoices(id)
) ENGINE=InnoDB;
