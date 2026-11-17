CREATE DATABASE stylehub_db;
USE stylehub_db;


-- 1. CUSTOMER ACCOUNTS
CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. PRODUCT CATEGORIES
CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image_path VARCHAR(255)
) ENGINE=InnoDB;

-- 3. CUSTOMER DELIVERY ADDRESSES
CREATE TABLE IF NOT EXISTS addresses (
    address_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    district VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100) NOT NULL DEFAULT 'Sri Lanka',
    is_default BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT fk_address_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. CLOTHING PRODUCTS
CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_product_price CHECK (base_price >= 0),

    CONSTRAINT fk_product_category
        FOREIGN KEY (category_id)
        REFERENCES categories(category_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. PRODUCT SIZES, COLOURS AND STOCK
CREATE TABLE IF NOT EXISTS product_variants (
    variant_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    size VARCHAR(20) NOT NULL,
    colour VARCHAR(50) NOT NULL,
    sku VARCHAR(80) NOT NULL UNIQUE,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    price_override DECIMAL(10,2),

    CONSTRAINT uq_product_variant
        UNIQUE (product_id, size, colour),

    CONSTRAINT chk_variant_price
        CHECK (price_override IS NULL OR price_override >= 0),

    CONSTRAINT fk_variant_product
        FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. PRODUCT IMAGES
CREATE TABLE IF NOT EXISTS product_images (
    image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    is_primary BOOLEAN NOT NULL DEFAULT FALSE,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,

    CONSTRAINT fk_image_product
        FOREIGN KEY (product_id)
        REFERENCES products(product_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. CUSTOMER ORDERS
CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    address_id INT UNSIGNED NULL,
    recipient_name VARCHAR(100) NOT NULL,
    delivery_phone VARCHAR(20) NOT NULL,
    delivery_address TEXT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,

    payment_method ENUM('COD','DEMO_CARD') NOT NULL,
    payment_status ENUM('pending','paid','failed')
        NOT NULL DEFAULT 'pending',
    order_status ENUM(
        'pending','confirmed','shipped','delivered','cancelled'
    ) NOT NULL DEFAULT 'pending',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_order_subtotal CHECK (subtotal >= 0),
    CONSTRAINT chk_order_shipping CHECK (shipping_fee >= 0),
    CONSTRAINT chk_order_total CHECK (total_amount >= 0),

    CONSTRAINT fk_order_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_order_address
        FOREIGN KEY (address_id)
        REFERENCES addresses(address_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. INDIVIDUAL ORDER PRODUCTS
CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    size VARCHAR(20) NOT NULL,
    colour VARCHAR(50) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,

    CONSTRAINT chk_item_quantity CHECK (quantity > 0),
    CONSTRAINT chk_item_price CHECK (unit_price >= 0),
    CONSTRAINT chk_item_total CHECK (line_total >= 0),

    CONSTRAINT fk_item_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_item_variant
        FOREIGN KEY (variant_id)
        REFERENCES product_variants(variant_id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. WEBSITE CONTACT FORM
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,

    status ENUM('new','read','replied')
        NOT NULL DEFAULT 'new',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_message_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;



SHOW TABLES;

INSERT IGNORE INTO categories
(category_name, description)
VALUES
('Men', 'Fashion and clothing for men'),
('Women', 'Fashion and clothing for women'),
('Kids', 'Clothing for children'),
('Accessories', 'Fashion accessories');

SELECT * FROM categories;


INSERT INTO products
(category_id, product_name, description,
 base_price, is_featured, is_active)
VALUES
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Men'),
    'Classic Cotton T-Shirt',
    'Comfortable cotton T-shirt for everyday wear',
    2500.00, TRUE, TRUE
),
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Men'),
    'Slim Fit Denim Jeans',
    'Modern blue denim jeans with a slim fit',
    5500.00, TRUE, TRUE
),
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Women'),
    'Floral Summer Dress',
    'Lightweight floral dress for casual occasions',
    4200.00, TRUE, TRUE
),
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Women'),
    'Elegant Ladies Blouse',
    'Stylish blouse for casual and formal wear',
    3200.00, FALSE, TRUE
),
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Kids'),
    'Kids Casual T-Shirt',
    'Soft and comfortable T-shirt for children',
    1800.00, TRUE, TRUE
),
(
    (SELECT category_id FROM categories
     WHERE category_name = 'Accessories'),
    'Fashion Handbag',
    'Trendy everyday handbag',
    3800.00, FALSE, TRUE
);

SELECT
    p.product_id,
    p.product_name,
    c.category_name,
    p.base_price
FROM products p
JOIN categories c
    ON p.category_id = c.category_id;
    

INSERT INTO product_variants
(product_id, size, colour, sku, stock_quantity)
VALUES
(
    (SELECT product_id FROM products
     WHERE product_name = 'Classic Cotton T-Shirt' LIMIT 1),
    'S', 'Black', 'TSH-BLK-S', 15
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Classic Cotton T-Shirt' LIMIT 1),
    'M', 'Black', 'TSH-BLK-M', 20
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Classic Cotton T-Shirt' LIMIT 1),
    'L', 'White', 'TSH-WHT-L', 10
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Slim Fit Denim Jeans' LIMIT 1),
    '32', 'Blue', 'JNS-BLU-32', 12
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Floral Summer Dress' LIMIT 1),
    'M', 'Pink', 'DRS-PNK-M', 8
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Elegant Ladies Blouse' LIMIT 1),
    'M', 'White', 'BLS-WHT-M', 14
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Kids Casual T-Shirt' LIMIT 1),
    '6-8Y', 'Blue', 'KTS-BLU-68', 10
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Fashion Handbag' LIMIT 1),
    'One Size', 'Brown', 'BAG-BRN-OS', 7
);

SELECT
    p.product_name,
    v.size,
    v.colour,
    v.sku,
    v.stock_quantity
FROM product_variants v
JOIN products p
    ON v.product_id = p.product_id;
    
INSERT INTO product_images
(product_id, image_path, alt_text, is_primary, display_order)
VALUES
(
    (SELECT product_id FROM products
     WHERE product_name = 'Classic Cotton T-Shirt' LIMIT 1),
    'assets/images/products/tshirt-black.jpg',
    'Black cotton T-shirt',
    TRUE, 1
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Slim Fit Denim Jeans' LIMIT 1),
    'assets/images/products/jeans-blue.jpg',
    'Blue denim jeans',
    TRUE, 1
),
(
    (SELECT product_id FROM products
     WHERE product_name = 'Floral Summer Dress' LIMIT 1),
    'assets/images/products/floral-dress.jpg',
    'Floral summer dress',
    TRUE, 1
);    

INSERT INTO contact_messages
(full_name, email, subject, message)
VALUES
(
    'Test Customer',
    'customer@example.com',
    'Product Availability',
    'Is the classic cotton T-shirt available in size M?'
);

SELECT * FROM contact_messages;


SELECT 'users' AS table_name, COUNT(*) AS total
FROM users
UNION ALL SELECT 'addresses', COUNT(*) FROM addresses
UNION ALL SELECT 'categories', COUNT(*) FROM categories
UNION ALL SELECT 'products', COUNT(*) FROM products
UNION ALL SELECT 'product_variants', COUNT(*) FROM product_variants
UNION ALL SELECT 'product_images', COUNT(*) FROM product_images
UNION ALL SELECT 'orders', COUNT(*) FROM orders
UNION ALL SELECT 'order_items', COUNT(*) FROM order_items
UNION ALL SELECT 'contact_messages', COUNT(*) FROM contact_messages;

USE stylehub_db;


SELECT DATABASE();
SHOW DATABASES;

show tables;


DESCRIBE categories;

DESCRIBE products;


USE stylehub_db;

DESCRIBE product_images;

SELECT * FROM categories;


SELECT * FROM products LIMIT 10;


USE stylehub_db;

SELECT
    p.product_id,
    p.product_name,
    pi.image_path,
    pi.alt_text,
    pi.is_primary
FROM products p
LEFT JOIN product_images pi
    ON p.product_id = pi.product_id
ORDER BY
    p.product_id,
    pi.is_primary DESC;


USE stylehub_db;

START TRANSACTION;

-- PRODUCT 1: CLASSIC COTTON T-SHIRT
UPDATE product_images
SET
    image_path = 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=85',
    alt_text = 'Classic cotton T-shirt',
    is_primary = 1
WHERE product_id = 1;


-- PRODUCT 2: SLIM FIT DENIM JEANS
UPDATE product_images
SET
    image_path = 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=85',
    alt_text = 'Blue slim fit denim jeans',
    is_primary = 1
WHERE product_id = 2;


-- PRODUCT 3: FLORAL SUMMER DRESS
UPDATE product_images
SET
    image_path = 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=85',
    alt_text = 'Floral summer dress',
    is_primary = 1
WHERE product_id = 3;


-- PRODUCT 4: ELEGANT LADIES BLOUSE
INSERT INTO product_images
    (product_id, image_path, alt_text, is_primary, display_order)

SELECT
    4,
    'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=85',
    'Elegant ladies fashion outfit',
    1,
    1

WHERE NOT EXISTS (
    SELECT 1
    FROM product_images
    WHERE product_id = 4 AND is_primary = 1
);


-- PRODUCT 5: KIDS CASUAL T-SHIRT
INSERT INTO product_images
    (product_id, image_path, alt_text, is_primary, display_order)

SELECT
    5,
    'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?auto=format&fit=crop&w=900&q=85',
    'Kids casual clothing',
    1,
    1

WHERE NOT EXISTS (
    SELECT 1
    FROM product_images
    WHERE product_id = 5 AND is_primary = 1
);


-- PRODUCT 6: FASHION HANDBAG
INSERT INTO product_images
    (product_id, image_path, alt_text, is_primary, display_order)

SELECT
    6,
    'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=900&q=85',
    'Fashion handbag',
    1,
    1

WHERE NOT EXISTS (
    SELECT 1
    FROM product_images
    WHERE product_id = 6 AND is_primary = 1
);

COMMIT;


SELECT
    p.product_name,
    pi.image_path,
    pi.alt_text
FROM products p
LEFT JOIN product_images pi
    ON p.product_id = pi.product_id
    AND pi.is_primary = 1
ORDER BY p.product_id;

USE stylehub_db;

DESCRIBE product_variants;

SELECT * FROM product_variants LIMIT 10;














USE stylehub_db;

-- =========================================
-- STYLEHUB: ADD 13 MEN'S PRODUCTS
-- CATEGORY ID: 1
-- =========================================

DROP TEMPORARY TABLE IF EXISTS temp_men_products;

CREATE TEMPORARY TABLE temp_men_products (

    product_name VARCHAR(150),
    description TEXT,
    base_price DECIMAL(10,2),
    image_path VARCHAR(255),

    size_a VARCHAR(30),
    colour_a VARCHAR(50),
    sku_a VARCHAR(80),
    stock_a INT UNSIGNED,

    size_b VARCHAR(30),
    colour_b VARCHAR(50),
    sku_b VARCHAR(80),
    stock_b INT UNSIGNED

);


-- =========================================
-- PRODUCT DATA
-- =========================================

INSERT INTO temp_men_products VALUES

(
    'Oxford Casual Shirt',
    'A smart casual Oxford shirt designed for everyday comfort and versatile styling.',
    3500.00,
    'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85',
    'M', 'White', 'MEN-OXF-M-WHT', 12,
    'L', 'Blue', 'MEN-OXF-L-BLU', 10
),

(
    'Premium Polo T-Shirt',
    'A comfortable polo T-shirt with a clean design suitable for casual occasions.',
    2800.00,
    'https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=900&q=85',
    'M', 'Navy', 'MEN-POL-M-NVY', 15,
    'L', 'Black', 'MEN-POL-L-BLK', 12
),

(
    'Regular Fit Chinos',
    'Versatile regular-fit chinos suitable for casual and smart everyday outfits.',
    4500.00,
    'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=900&q=85',
    '32', 'Beige', 'MEN-CHI-32-BGE', 10,
    '34', 'Khaki', 'MEN-CHI-34-KHK', 10
),

(
    'Classic Formal Shirt',
    'A classic formal shirt suitable for office wear, meetings and special occasions.',
    3900.00,
    'https://images.unsplash.com/photo-1603252109303-2751441dd157?auto=format&fit=crop&w=900&q=85',
    'M', 'White', 'MEN-FOR-M-WHT', 12,
    'L', 'Blue', 'MEN-FOR-L-BLU', 10
),

(
    'Lightweight Hoodie',
    'A lightweight hoodie designed for relaxed everyday wear and comfortable layering.',
    5200.00,
    'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=85',
    'M', 'Grey', 'MEN-HOO-M-GRY', 8,
    'L', 'Black', 'MEN-HOO-L-BLK', 10
),

(
    'Casual Cargo Pants',
    'Practical casual cargo pants with a relaxed look for everyday activities.',
    4800.00,
    'https://images.unsplash.com/photo-1517438476312-10d79c077509?auto=format&fit=crop&w=900&q=85',
    '32', 'Olive', 'MEN-CAR-32-OLV', 9,
    '34', 'Black', 'MEN-CAR-34-BLK', 11
),

(
    'Striped Casual Shirt',
    'A modern striped shirt that adds a smart casual touch to your wardrobe.',
    3500.00,
    'https://images.unsplash.com/photo-1529139574466-a303027c1d8?auto=format&fit=crop&w=900&q=85',
    'M', 'Blue', 'MEN-STR-M-BLU', 10,
    'L', 'White', 'MEN-STR-L-WHT', 12
),

(
    'Slim Fit Trousers',
    'Modern slim-fit trousers suitable for smart casual and formal styling.',
    4900.00,
    'https://images.unsplash.com/photo-1506629905607-d9a8d5e8e6d7?auto=format&fit=crop&w=900&q=85',
    '32', 'Black', 'MEN-TRS-32-BLK', 10,
    '34', 'Charcoal', 'MEN-TRS-34-CHR', 9
),

(
    'Classic Denim Jacket',
    'A timeless denim jacket designed for casual outfits and versatile layering.',
    6500.00,
    'https://images.unsplash.com/photo-1551028719-00167b16eac5?auto=format&fit=crop&w=900&q=85',
    'M', 'Blue', 'MEN-DNJ-M-BLU', 8,
    'L', 'Blue', 'MEN-DNJ-L-BLU', 10
),

(
    'Basic Crew Neck T-Shirt',
    'A simple crew-neck T-shirt that works well with everyday casual outfits.',
    2200.00,
    'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?auto=format&fit=crop&w=900&q=85',
    'M', 'White', 'MEN-CRW-M-WHT', 15,
    'L', 'Black', 'MEN-CRW-L-BLK', 15
),

(
    'Cotton Casual Shorts',
    'Comfortable cotton shorts suitable for relaxed days and warm weather.',
    2600.00,
    'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?auto=format&fit=crop&w=900&q=85',
    'M', 'Beige', 'MEN-SHO-M-BGE', 10,
    'L', 'Navy', 'MEN-SHO-L-NVY', 10
),

(
    'Casual Sweatshirt',
    'A comfortable sweatshirt with a relaxed fit for everyday casual styling.',
    4700.00,
    'https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=900&q=85',
    'M', 'Grey', 'MEN-SWT-M-GRY', 9,
    'L', 'Olive', 'MEN-SWT-L-OLV', 9
),

(
    'Linen Blend Shirt',
    'A lightweight linen-blend shirt designed for comfortable warm-weather outfits.',
    3600.00,
    'https://images.unsplash.com/photo-1618354691229-88d47f285158?auto=format&fit=crop&w=900&q=85',
    'M', 'Beige', 'MEN-LIN-M-BGE', 10,
    'L', 'White', 'MEN-LIN-L-WHT', 10
);


-- =========================================
-- INSERT PRODUCTS WITHOUT DUPLICATES
-- =========================================

INSERT INTO products
(
    category_id,
    product_name,
    description,
    base_price,
    is_featured,
    is_active
)

SELECT
    1,
    t.product_name,
    t.description,
    t.base_price,
    0,
    1

FROM temp_men_products t

WHERE NOT EXISTS (

    SELECT 1
    FROM products p

    WHERE p.category_id = 1
      AND p.product_name = t.product_name

);


-- =========================================
-- INSERT PRODUCT IMAGES
-- =========================================

INSERT INTO product_images
(
    product_id,
    image_path,
    alt_text,
    is_primary,
    display_order
)

SELECT
    p.product_id,
    t.image_path,
    t.product_name,
    1,
    1

FROM temp_men_products t

INNER JOIN products p
    ON p.category_id = 1
   AND p.product_name = t.product_name

WHERE NOT EXISTS (

    SELECT 1
    FROM product_images pi

    WHERE pi.product_id = p.product_id
      AND pi.is_primary = 1

);


-- =========================================
-- INSERT FIRST VARIANT FOR EACH PRODUCT
-- =========================================

INSERT INTO product_variants
(
    product_id,
    size,
    colour,
    sku,
    stock_quantity,
    price_override
)

SELECT
    p.product_id,
    t.size_a,
    t.colour_a,
    t.sku_a,
    t.stock_a,
    NULL

FROM temp_men_products t

INNER JOIN products p
    ON p.category_id = 1
   AND p.product_name = t.product_name

WHERE NOT EXISTS (

    SELECT 1
    FROM product_variants pv

    WHERE pv.sku = t.sku_a

);


-- =========================================
-- INSERT SECOND VARIANT FOR EACH PRODUCT
-- =========================================

INSERT INTO product_variants
(
    product_id,
    size,
    colour,
    sku,
    stock_quantity,
    price_override
)

SELECT
    p.product_id,
    t.size_b,
    t.colour_b,
    t.sku_b,
    t.stock_b,
    NULL

FROM temp_men_products t

INNER JOIN products p
    ON p.category_id = 1
   AND p.product_name = t.product_name

WHERE NOT EXISTS (

    SELECT 1
    FROM product_variants pv

    WHERE pv.sku = t.sku_b

);


-- =========================================
-- VERIFY MEN'S CATALOGUE
-- =========================================

SELECT
    p.product_id,
    p.product_name,
    p.base_price,
    COUNT(DISTINCT pv.variant_id) AS variants,
    COUNT(DISTINCT pi.image_id) AS images

FROM products p

LEFT JOIN product_variants pv
    ON p.product_id = pv.product_id

LEFT JOIN product_images pi
    ON p.product_id = pi.product_id

WHERE p.category_id = 1

GROUP BY
    p.product_id,
    p.product_name,
    p.base_price

ORDER BY p.product_id;


-- CATEGORY TOTAL

SELECT
    c.category_name,
    COUNT(p.product_id) AS total_products

FROM categories c

LEFT JOIN products p
    ON c.category_id = p.category_id
   AND p.is_active = 1

WHERE c.category_id = 1

GROUP BY c.category_id, c.category_name;


DROP TEMPORARY TABLE temp_men_products;


USE stylehub_db;

-- 1. FIX STRIPED CASUAL SHIRT
-- Reuse a working men's shirt image.

UPDATE product_images pi
INNER JOIN products p
    ON pi.product_id = p.product_id
SET
    pi.image_path =
    'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85',
    pi.alt_text = 'Men striped casual shirt',
    pi.is_primary = 1
WHERE p.product_name = 'Striped Casual Shirt'
  AND p.category_id = 1;


-- 2. FIX SLIM FIT TROUSERS
-- Reuse a working men's trousers image.

UPDATE product_images pi
INNER JOIN products p
    ON pi.product_id = p.product_id
SET
    pi.image_path =
    'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=900&q=85',
    pi.alt_text = 'Men casual trousers',
    pi.is_primary = 1
WHERE p.product_name = 'Slim Fit Trousers'
  AND p.category_id = 1;


-- 3. FIX BASIC CREW NECK T-SHIRT
-- Use a neutral men's T-shirt product photograph.

UPDATE product_images pi
INNER JOIN products p
    ON pi.product_id = p.product_id
SET
    pi.image_path =
    'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=85',
    pi.alt_text = 'Men basic crew neck cotton T-shirt',
    pi.is_primary = 1
WHERE p.product_name = 'Basic Crew Neck T-Shirt'
  AND p.category_id = 1;
  
  
  
  
  
USE stylehub_db;

DROP TEMPORARY TABLE IF EXISTS temp_new_products;

CREATE TEMPORARY TABLE temp_new_products (
    category_id INT UNSIGNED,
    product_name VARCHAR(150),
    description TEXT,
    base_price DECIMAL(10,2),
    image_path VARCHAR(255),
    size_a VARCHAR(30),
    colour_a VARCHAR(50),
    sku_a VARCHAR(80),
    stock_a INT UNSIGNED,
    size_b VARCHAR(30),
    colour_b VARCHAR(50),
    sku_b VARCHAR(80),
    stock_b INT UNSIGNED
);

-- =========================================
-- WOMEN: 13 PRODUCTS
-- CATEGORY ID: 2
-- =========================================

INSERT INTO temp_new_products VALUES

(2,'Cotton Everyday Blouse','A comfortable cotton blouse for everyday casual and smart outfits.',3200.00,'https://images.unsplash.com/photo-1581044777550-4cfa60707c03?auto=format&fit=crop&w=900&q=85','S','White','WOM-BLO-S-WHT',12,'M','Beige','WOM-BLO-M-BGE',10),

(2,'Printed Midi Dress','A stylish printed midi dress suitable for casual outings and special occasions.',4800.00,'https://images.unsplash.com/photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=900&q=85','S','Floral','WOM-MID-S-FLR',8,'M','Pink','WOM-MID-M-PNK',10),

(2,'High Waist Womens Jeans','Modern high-waist denim jeans designed for a comfortable and flattering fit.',5200.00,'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=900&q=85','28','Blue','WOM-JNS-28-BLU',10,'30','Blue','WOM-JNS-30-BLU',12),

(2,'Casual Tunic Top','A versatile tunic top for relaxed everyday styling.',2900.00,'https://images.unsplash.com/photo-1551232864-3f0890e580d9?auto=format&fit=crop&w=900&q=85','S','Cream','WOM-TUN-S-CRM',10,'M','Olive','WOM-TUN-M-OLV',10),

(2,'Linen Wide Leg Trousers','Lightweight wide-leg trousers for a relaxed and elegant look.',4500.00,'https://images.unsplash.com/photo-1594633312681-425c7b97ccd1?auto=format&fit=crop&w=900&q=85','28','Beige','WOM-WLG-28-BGE',9,'30','Black','WOM-WLG-30-BLK',10),

(2,'Pleated Midi Skirt','A beautifully styled pleated skirt for casual and semi-formal outfits.',3800.00,'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?auto=format&fit=crop&w=900&q=85','S','Black','WOM-SKT-S-BLK',8,'M','Brown','WOM-SKT-M-BRN',9),

(2,'Soft Knit Cardigan','A soft and comfortable cardigan for stylish layering.',4900.00,'https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=900&q=85','S','Cream','WOM-CAR-S-CRM',8,'M','Grey','WOM-CAR-M-GRY',10),

(2,'Everyday Kurti','A comfortable everyday kurti with a simple and elegant design.',3500.00,'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?auto=format&fit=crop&w=900&q=85','S','Blue','WOM-KUR-S-BLU',10,'M','Green','WOM-KUR-M-GRN',10),

(2,'Floral Maxi Dress','A flowing floral maxi dress for summer events and casual occasions.',5900.00,'https://images.unsplash.com/photo-1539008835657-9e8e9680c956?auto=format&fit=crop&w=900&q=85','S','Floral','WOM-MAX-S-FLR',7,'M','Pink','WOM-MAX-M-PNK',8),

(2,'Classic Button Shirt','A classic button-front shirt for professional and casual styling.',3600.00,'https://images.unsplash.com/photo-1485230895905-ec40ba36b9bc?auto=format&fit=crop&w=900&q=85','S','White','WOM-SHT-S-WHT',10,'M','Blue','WOM-SHT-M-BLU',10),

(2,'Casual Co-ord Set','A coordinated two-piece outfit designed for effortless everyday fashion.',6500.00,'https://images.unsplash.com/photo-1566206091558-7f218b696731?auto=format&fit=crop&w=900&q=85','S','Beige','WOM-COR-S-BGE',7,'M','Black','WOM-COR-M-BLK',8),

(2,'Straight Fit Womens Pants','Comfortable straight-fit trousers for modern everyday outfits.',4200.00,'https://images.unsplash.com/photo-1591369822096-ffd140ec948f?auto=format&fit=crop&w=900&q=85','28','Black','WOM-PNT-28-BLK',10,'30','Beige','WOM-PNT-30-BGE',10),

(2,'Sleeveless Summer Top','A lightweight sleeveless top suitable for warm-weather styling.',2400.00,'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=900&q=85','S','White','WOM-SUM-S-WHT',12,'M','Pink','WOM-SUM-M-PNK',12);


-- =========================================
-- KIDS: 14 PRODUCTS
-- CATEGORY ID: 3
-- =========================================

INSERT INTO temp_new_products VALUES

(3,'Boys Polo Shirt','A comfortable polo shirt designed for active everyday wear.',2200.00,'https://images.unsplash.com/photo-1503919005314-30d93d07d823?auto=format&fit=crop&w=900&q=85','4-6Y','Blue','KID-POL-46-BLU',10,'6-8Y','Navy','KID-POL-68-NVY',10),

(3,'Girls Floral Dress','A colourful floral dress for parties, family outings and everyday occasions.',3200.00,'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=900&q=85','4-6Y','Pink','KID-DRS-46-PNK',8,'6-8Y','Purple','KID-DRS-68-PUR',8),

(3,'Kids Denim Shorts','Lightweight denim shorts for comfortable play and casual activities.',2400.00,'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=900&q=85','4-6Y','Blue','KID-SHO-46-BLU',10,'6-8Y','Blue','KID-SHO-68-BLU',10),

(3,'Kids Lightweight Hoodie','A soft hoodie for comfortable everyday wear and cooler weather.',3500.00,'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?auto=format&fit=crop&w=900&q=85','4-6Y','Navy','KID-HOO-46-NVY',8,'6-8Y','Grey','KID-HOO-68-GRY',8),

(3,'Kids Cotton Leggings','Soft cotton leggings designed for easy movement and everyday comfort.',1900.00,'https://images.unsplash.com/photo-1519457431-44ccd64a579b?auto=format&fit=crop&w=900&q=85','4-6Y','Black','KID-LEG-46-BLK',12,'6-8Y','Pink','KID-LEG-68-PNK',10),

(3,'Kids Printed T-Shirt','A playful printed T-shirt for school holidays and casual activities.',2000.00,'https://images.unsplash.com/photo-1471286174890-9c112ffca5b4?auto=format&fit=crop&w=900&q=85','4-6Y','White','KID-PRT-46-WHT',10,'6-8Y','Blue','KID-PRT-68-BLU',10),

(3,'Kids Casual Shirt','A smart casual shirt for family gatherings and special occasions.',2700.00,'https://images.unsplash.com/photo-1503919005314-30d93d07d823?auto=format&fit=crop&w=900&q=85','4-6Y','White','KID-SHT-46-WHT',8,'6-8Y','Blue','KID-SHT-68-BLU',8),

(3,'Girls Casual Skirt','A comfortable skirt for casual outfits and everyday activities.',2300.00,'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=900&q=85','4-6Y','Pink','KID-SKT-46-PNK',8,'6-8Y','Blue','KID-SKT-68-BLU',8),

(3,'Kids Jogger Pants','Relaxed jogger pants designed for play, comfort and movement.',2600.00,'https://images.unsplash.com/photo-1519457431-44ccd64a579b?auto=format&fit=crop&w=900&q=85','4-6Y','Grey','KID-JOG-46-GRY',10,'6-8Y','Black','KID-JOG-68-BLK',10),

(3,'Kids Pajama Set','A soft two-piece sleepwear set designed for comfortable nights.',2900.00,'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?auto=format&fit=crop&w=900&q=85','4-6Y','Blue','KID-PJM-46-BLU',8,'6-8Y','Pink','KID-PJM-68-PNK',8),

(3,'Kids Warm Sweater','A comfortable sweater for cooler days and casual layering.',3400.00,'https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=900&q=85','4-6Y','Brown','KID-SWT-46-BRN',7,'6-8Y','Cream','KID-SWT-68-CRM',7),

(3,'Kids Denim Jacket','A casual denim jacket for stylish everyday outfits.',3900.00,'https://images.unsplash.com/photo-1503919005314-30d93d07d823?auto=format&fit=crop&w=900&q=85','4-6Y','Blue','KID-DNJ-46-BLU',7,'6-8Y','Blue','KID-DNJ-68-BLU',8),

(3,'Kids Summer Shorts','Lightweight shorts for outdoor activities and warm weather.',1800.00,'https://images.unsplash.com/photo-1519457431-44ccd64a579b?auto=format&fit=crop&w=900&q=85','4-6Y','Green','KID-SUM-46-GRN',10,'6-8Y','Yellow','KID-SUM-68-YLW',10),

(3,'Kids Party Dress','A stylish party dress for birthdays and family celebrations.',4200.00,'https://images.unsplash.com/photo-1516627145497-ae6968895b74?auto=format&fit=crop&w=900&q=85','4-6Y','Pink','KID-PTY-46-PNK',6,'6-8Y','Red','KID-PTY-68-RED',6);


-- =========================================
-- ACCESSORIES: 14 PRODUCTS
-- CATEGORY ID: 4
-- =========================================

INSERT INTO temp_new_products VALUES

(4,'Classic Leather-look Wallet','A compact everyday wallet with a practical design and multiple compartments.',2200.00,'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-WAL-OS-BLK',12,'One Size','Brown','ACC-WAL-OS-BRN',10),

(4,'Classic Fashion Belt','A versatile belt designed to complement casual and smart outfits.',1800.00,'https://images.unsplash.com/photo-1624222247344-550fb8d4a3f7?auto=format&fit=crop&w=900&q=85','M','Black','ACC-BEL-M-BLK',10,'L','Brown','ACC-BEL-L-BRN',10),

(4,'Canvas Everyday Backpack','A practical canvas backpack for everyday use, study and travel.',4200.00,'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-BAG-OS-BLK',8,'One Size','Beige','ACC-BAG-OS-BGE',8),

(4,'Minimal Wristwatch','A clean and minimal wristwatch suitable for everyday styling.',5500.00,'https://images.unsplash.com/photo-1523170335258-f5ed11844a49?auto=format&fit=crop&w=900&q=85','One Size','Silver','ACC-WAT-OS-SLV',7,'One Size','Black','ACC-WAT-OS-BLK',7),

(4,'Classic Sunglasses','Modern sunglasses designed to complete casual outdoor outfits.',2500.00,'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-SUN-OS-BLK',12,'One Size','Brown','ACC-SUN-OS-BRN',10),

(4,'Everyday Tote Bag','A spacious tote bag for shopping, work and everyday essentials.',3200.00,'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=85','One Size','Beige','ACC-TOT-OS-BGE',9,'One Size','Black','ACC-TOT-OS-BLK',9),

(4,'Classic Baseball Cap','A simple baseball cap for casual outfits and outdoor activities.',1500.00,'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-CAP-OS-BLK',12,'One Size','Navy','ACC-CAP-OS-NVY',12),

(4,'Crossbody Shoulder Bag','A compact shoulder bag for carrying everyday personal essentials.',3900.00,'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=900&q=85','One Size','Brown','ACC-CRO-OS-BRN',8,'One Size','Black','ACC-CRO-OS-BLK',8),

(4,'Leather-look Card Holder','A slim card holder designed for convenient everyday storage.',1400.00,'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-CRD-OS-BLK',12,'One Size','Brown','ACC-CRD-OS-BRN',10),

(4,'Fashion Hair Accessories Set','A coordinated collection of simple accessories for everyday hairstyles.',1600.00,'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=900&q=85','One Size','Brown','ACC-HAI-OS-BRN',10,'One Size','Black','ACC-HAI-OS-BLK',10),

(4,'Lightweight Fashion Scarf','A versatile lightweight scarf for casual and elegant styling.',1900.00,'https://images.unsplash.com/photo-1601924994987-69e26d50dc26?auto=format&fit=crop&w=900&q=85','One Size','Beige','ACC-SCA-OS-BGE',8,'One Size','Blue','ACC-SCA-OS-BLU',8),

(4,'Travel Organizer Pouch','A compact organizer pouch for keeping personal items together while travelling.',2100.00,'https://images.unsplash.com/photo-1622560480654-d96214fdc887?auto=format&fit=crop&w=900&q=85','One Size','Black','ACC-POU-OS-BLK',10,'One Size','Olive','ACC-POU-OS-OLV',10),

(4,'Fashion Earrings','A stylish accessory designed to complement everyday and occasion outfits.',1700.00,'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=900&q=85','One Size','Gold','ACC-EAR-OS-GLD',10,'One Size','Silver','ACC-EAR-OS-SLV',10),

(4,'Minimal Bracelet','A simple bracelet designed for subtle everyday styling.',1800.00,'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=900&q=85','One Size','Gold','ACC-BRC-OS-GLD',8,'One Size','Silver','ACC-BRC-OS-SLV',8);


-- =========================================
-- INSERT PRODUCTS
-- =========================================

INSERT INTO products
(
    category_id,
    product_name,
    description,
    base_price,
    is_featured,
    is_active
)
SELECT
    t.category_id,
    t.product_name,
    t.description,
    t.base_price,
    0,
    1
FROM temp_new_products t
WHERE NOT EXISTS (
    SELECT 1
    FROM products p
    WHERE p.category_id = t.category_id
      AND p.product_name = t.product_name
);


-- =========================================
-- INSERT PRODUCT IMAGES
-- =========================================

INSERT INTO product_images
(
    product_id,
    image_path,
    alt_text,
    is_primary,
    display_order
)
SELECT
    p.product_id,
    t.image_path,
    t.product_name,
    1,
    1
FROM temp_new_products t
INNER JOIN products p
    ON p.category_id = t.category_id
   AND p.product_name = t.product_name
WHERE NOT EXISTS (
    SELECT 1
    FROM product_images pi
    WHERE pi.product_id = p.product_id
      AND pi.is_primary = 1
);


-- =========================================
-- INSERT FIRST VARIANTS
-- =========================================

INSERT INTO product_variants
(
    product_id,
    size,
    colour,
    sku,
    stock_quantity,
    price_override
)
SELECT
    p.product_id,
    t.size_a,
    t.colour_a,
    t.sku_a,
    t.stock_a,
    NULL
FROM temp_new_products t
INNER JOIN products p
    ON p.category_id = t.category_id
   AND p.product_name = t.product_name
WHERE NOT EXISTS (
    SELECT 1
    FROM product_variants pv
    WHERE pv.sku = t.sku_a
);


-- =========================================
-- INSERT SECOND VARIANTS
-- =========================================

INSERT INTO product_variants
(
    product_id,
    size,
    colour,
    sku,
    stock_quantity,
    price_override
)
SELECT
    p.product_id,
    t.size_b,
    t.colour_b,
    t.sku_b,
    t.stock_b,
    NULL
FROM temp_new_products t
INNER JOIN products p
    ON p.category_id = t.category_id
   AND p.product_name = t.product_name
WHERE NOT EXISTS (
    SELECT 1
    FROM product_variants pv
    WHERE pv.sku = t.sku_b
);


-- =========================================
-- VERIFY ALL FOUR CATEGORIES
-- =========================================

SELECT
    c.category_id,
    c.category_name,
    COUNT(p.product_id) AS total_products
FROM categories c
LEFT JOIN products p
    ON c.category_id = p.category_id
   AND p.is_active = 1
GROUP BY c.category_id, c.category_name
ORDER BY c.category_id;


-- VERIFY TOTAL PRODUCTS

SELECT COUNT(*) AS total_active_products
FROM products
WHERE is_active = 1;


-- VERIFY NEW VARIANTS

SELECT
    c.category_name,
    COUNT(pv.variant_id) AS total_variants
FROM categories c
LEFT JOIN products p
    ON c.category_id = p.category_id
LEFT JOIN product_variants pv
    ON p.product_id = pv.product_id
GROUP BY c.category_id, c.category_name
ORDER BY c.category_id;


DROP TEMPORARY TABLE temp_new_products;


USE stylehub_db;

UPDATE product_images pi
INNER JOIN products p
    ON pi.product_id = p.product_id
SET
    pi.image_path =
    'https://images.unsplash.com/photo-1664286074176-5206ee5dc878?auto=format&fit=crop&w=900&q=85',
    pi.alt_text = 'Classic leather fashion belt',
    pi.is_primary = 1
WHERE p.product_name = 'Classic Fashion Belt'
  AND p.category_id = 4;

DESCRIBE orders;
DESCRIBE order_items;
DESCRIBE product_variants;

SELECT *
FROM order_items
WHERE order_id = 3;

SELECT
    pv.variant_id,
    p.product_name,
    pv.size,
    pv.colour,
    pv.stock_quantity
FROM product_variants pv
INNER JOIN products p ON pv.product_id = p.product_id
WHERE pv.variant_id IN (
    SELECT variant_id
    FROM order_items
    WHERE order_id = 3
);


ALTER TABLE users
ADD COLUMN profile_image VARCHAR(255) NULL
AFTER phone;
