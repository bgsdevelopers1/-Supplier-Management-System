-- Cloudflare D1 (SQLite) Schema for Supply Chain Management System
-- Note: Do NOT include BEGIN TRANSACTION / COMMIT; Cloudflare D1 manages transactions automatically.

CREATE TABLE IF NOT EXISTS admin (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS area (
    area_id INTEGER PRIMARY KEY AUTOINCREMENT,
    area_name TEXT NOT NULL,
    area_code TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS categories (
    cat_id INTEGER PRIMARY KEY AUTOINCREMENT,
    cat_name TEXT NOT NULL UNIQUE,
    cat_details TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS unit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    unit_name TEXT NOT NULL UNIQUE,
    unit_details TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS distributor (
    dist_id INTEGER PRIMARY KEY AUTOINCREMENT,
    dist_name TEXT NOT NULL,
    dist_email TEXT DEFAULT '',
    dist_phone TEXT NOT NULL,
    dist_address TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS manufacturer (
    man_id INTEGER PRIMARY KEY AUTOINCREMENT,
    man_name TEXT NOT NULL,
    man_email TEXT DEFAULT '',
    man_phone TEXT NOT NULL,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS retailer (
    retailer_id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    address TEXT NOT NULL,
    area_id INTEGER NOT NULL,
    phone TEXT NOT NULL,
    email TEXT DEFAULT '',
    FOREIGN KEY (area_id) REFERENCES area(area_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS products (
    pro_id INTEGER PRIMARY KEY AUTOINCREMENT,
    pro_name TEXT NOT NULL,
    pro_desc TEXT DEFAULT '',
    pro_price REAL NOT NULL CHECK (pro_price >= 0),
    unit INTEGER NOT NULL,
    pro_cat INTEGER NOT NULL,
    quantity INTEGER DEFAULT NULL CHECK (quantity IS NULL OR quantity >= 0),
    FOREIGN KEY (unit) REFERENCES unit(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (pro_cat) REFERENCES categories(cat_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS orders (
    order_id INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT NOT NULL,
    retailer_id INTEGER NOT NULL,
    approved INTEGER NOT NULL DEFAULT 0 CHECK (approved IN (0, 1)),
    status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
    total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    FOREIGN KEY (retailer_id) REFERENCES retailer(retailer_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS order_items (
    order_items_id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    pro_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (pro_id) REFERENCES products(pro_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS invoice (
    invoice_id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL UNIQUE,
    retailer_id INTEGER NOT NULL,
    dist_id INTEGER NOT NULL,
    date TEXT NOT NULL,
    total_amount REAL NOT NULL CHECK (total_amount >= 0),
    comments TEXT DEFAULT '',
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (retailer_id) REFERENCES retailer(retailer_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (dist_id) REFERENCES distributor(dist_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS invoice_items (
    invoice_items_id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    FOREIGN KEY (invoice_id) REFERENCES invoice(invoice_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(pro_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- Indexes for foreign keys and search/filter queries
CREATE INDEX IF NOT EXISTS idx_retailer_area ON retailer(area_id);
CREATE INDEX IF NOT EXISTS idx_products_unit ON products(unit);
CREATE INDEX IF NOT EXISTS idx_products_cat ON products(pro_cat);
CREATE INDEX IF NOT EXISTS idx_orders_retailer ON orders(retailer_id);
CREATE INDEX IF NOT EXISTS idx_orders_date ON orders(date);
CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(approved, status);
CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_order_items_product ON order_items(pro_id);
CREATE INDEX IF NOT EXISTS idx_invoice_order ON invoice(order_id);
CREATE INDEX IF NOT EXISTS idx_invoice_retailer ON invoice(retailer_id);
CREATE INDEX IF NOT EXISTS idx_invoice_dist ON invoice(dist_id);
CREATE INDEX IF NOT EXISTS idx_invoice_date ON invoice(date);
CREATE INDEX IF NOT EXISTS idx_invoice_items_invoice ON invoice_items(invoice_id);
CREATE INDEX IF NOT EXISTS idx_invoice_items_product ON invoice_items(product_id);

-- Seed Data (all passwords hashed with bcrypt)
INSERT OR IGNORE INTO admin (id, username, password) VALUES
(1, 'admin', '$2y$10$lOcNYCdAOYXP6AC3snXubeFY/ezjCeSvHeqeTG7g0/V0Pm6V02E6K');

INSERT OR IGNORE INTO area (area_id, area_name, area_code) VALUES
(1, 'Sarkhej', 'SRKJ'),
(2, 'Vastrapur', 'VSTR'),
(3, 'Maninagar', 'MNGR'),
(4, 'New Ranip', 'NRANIP'),
(5, 'Vejalpur', 'VJLP');

INSERT OR IGNORE INTO categories (cat_id, cat_name, cat_details) VALUES
(1, 'Fast Food', 'Freshly baked savory puffs and stuffed buns'),
(2, 'Bread Buns', 'Daily bakery buns and loaves'),
(3, 'Counter Cakes', 'Whole celebration cakes'),
(4, 'Desserts', 'Sweet bakery treats'),
(5, 'Pastry Rs - 55', 'Assorted pastries'),
(6, 'Pastry Rs - 60', 'Assorted premium pastries'),
(7, 'Pastry Rs - 65', 'Special pastries'),
(8, 'Pastry Rs - 70', 'Signature pastries'),
(9, 'Add On Items', 'Sauces and bakery condiments'),
(10, 'Cakes', 'Custom order cakes'),
(11, 'Cheese Cake', 'Creamy cheesecakes');

INSERT OR IGNORE INTO unit (id, unit_name, unit_details) VALUES
(1, 'KG', 'Kilo Gram'),
(2, 'PCS', 'Pieces'),
(3, 'LTR', 'Litre');

INSERT OR IGNORE INTO distributor (dist_id, dist_name, dist_email, dist_phone, dist_address) VALUES
(1, 'Nishant Shah', 'nishant45@gmail.com', '8980769792', 'Alpha Mall, Vastrapur, Ahmedabad'),
(2, 'Rahul Pandey', 'rahul431@gmail.com', '9099432197', 'Gota, S.G. Highway, Ahmedabad'),
(3, 'Pawan Panchal', 'pawan.rocks@gmail.com', '7878025437', 'Modhera Stadium, Ahmedabad'),
(4, 'Pushpak Patel', 'pushpak@gmail.com', '9012376544', 'Navrangpura, Ahmedabad'),
(5, 'Haniket Patel', 'hanipatel@gmail.com', '8980745372', 'CTM, Ahmedabad');

INSERT OR IGNORE INTO manufacturer (man_id, man_name, man_email, man_phone, username, password) VALUES
(1, 'Suresh Kumar', 'suresh@gmail.com', '9890234510', 'suresh', '$2y$10$UstYbPu4xYULTxIIARMhZ.PvzhNj51VStKT6audmABoYuwX26L36u'),
(2, 'Ankit Pandya', 'ankitp@gmail.com', '8980956231', 'ankit', '$2y$10$gFCt9ydjyKNDn8Grq1hiSuZpMctKfq2j49ZoovarSec9EQ675xvsS'),
(3, 'Paawan Shah', 'paawanshah@gmail.com', '9934672300', 'paawan', '$2y$10$xorRJzfo7dhDmdb4B5sIqeM3aT1KAQRsC/HN2Prq.hul6792bIRvW'),
(4, 'Jainish Shah', 'jainishshah@gmail.com', '9807634905', 'jainish', '$2y$10$q5k4gWkuc0K9eAiH4DvCqeclYAUAJClKa0r5kRG5Y6fCRb65cPfce'),
(5, 'Krupal Joshi', 'krupal12@yahoo.co.in', '7634507610', 'krupal', '$2y$10$35cMyUVA0K1XMh.2au66e.qTZS9gh7UlQ/p1gusjlXPTEg7/0ftYK'),
(6, 'Janobe Bakery', 'janobe@gmail.com', '9876565421', 'janobe', '$2y$10$FbCAdWORAni3TU61.GjleOLU87yxjiMKQ3Fzn24MEqIKnaG4ylKsu');

INSERT OR IGNORE INTO retailer (retailer_id, username, password, address, area_id, phone, email) VALUES
(1, 'altaf', '$2y$10$DLNKlZNkZpXOeQfY72ZeGuuX7P/v9S7COcoKU735T0tCZ5d9d5Afy', 'A4 Ali Abad Appt, Kajal Park Soci, Sarkhej Road, Ahmedabad', 1, '9978454323', 'altafneva@gmail.com'),
(2, 'nayan', '$2y$10$pNF7FF5JkuEuaivGnGWjwegtxRPHB92M4YB5BdnfY9Gu2Odt1liS2', 'Opp. Shivalik Complex, Vastrapur, Ahmedabad', 2, '9898906523', 'nayan@gmail.com'),
(3, 'nishit', '$2y$10$ZQIdiYONu/SLa.Zk.g4KWumeNN1oZhhnQDYLOyYVfCTIZxdD2mi4e', 'B/H Kankaria Lake, Maninagar, Ahmedabad', 3, '8980941941', 'nishit@gmail.com'),
(4, 'dharmil', '$2y$10$1I/vwpzo.nfUsiK1ImoEeOVtJy/M/ZhRXSugcygtJPoTE.fAtvOEu', 'Near Vejalpur Police Station, Vejalpur, Ahmedabad', 5, '7865340091', 'dharmil123@gmail.com'),
(5, 'rajesh', '$2y$10$EjlXQwtWqBF1yydTObzDYOHIdNSj8CypUKp77I9s7KytxQMgUFeWu', 'C4-Pushpak Complex, New Ranip, Ahmedabad', 4, '7898902365', 'rajesh123@gmail.com');

INSERT OR IGNORE INTO products (pro_id, pro_name, pro_desc, pro_price, unit, pro_cat, quantity) VALUES
(1, 'Butter Puff', 'Flaky baked butter puff', 16.67, 2, 1, NULL),
(2, 'Corn Puff', 'Savory sweet corn puff', 16.67, 2, 1, NULL),
(3, 'Garlic Cheese Roll', 'Baked roll with garlic and cheese', 39.57, 2, 1, NULL),
(4, 'Butter Stuffed Bun', 'Soft bun with butter filling', 42.00, 2, 1, NULL),
(5, 'Paneer Tikka S. Bun', 'Spiced paneer stuffed bun', 52.50, 2, 1, NULL),
(6, 'Burger Bun 4 PCS', 'Pack of 4 sesame burger buns', 42.00, 2, 2, NULL),
(7, 'Hot Dog Bun 4 PCS', 'Pack of 4 soft hot dog buns', 46.00, 2, 2, NULL),
(8, 'Garlic Loaf', 'Freshly baked garlic bread loaf', 47.23, 2, 2, NULL),
(9, 'Dabeli Bun 12 PCS', 'Pack of 12 dabeli buns', 48.50, 2, 2, NULL),
(10, 'Pizza Base 4 PCS', 'Pack of 4 thin crust pizza bases', 35.65, 2, 2, NULL),
(11, 'Pizza Sauce', 'Rich herb tomato pizza sauce', 120.00, 1, 9, 60),
(12, 'Sweet Onion Sauce', 'Signature sweet onion dressing', 112.00, 1, 9, 74),
(13, 'Strawberry Cake 1 KG', 'Fresh cream strawberry cake', 381.67, 1, 3, NULL),
(14, 'Choco Chips Cake 1 KG', 'Rich chocolate chip cake', 480.00, 1, 3, NULL),
(15, 'Belgium Cake 1 KG', 'Dark Belgian chocolate cake', 395.67, 1, 3, NULL),
(16, 'Soup Sticks 200g', 'Crispy baked soup sticks', 23.00, 2, 5, 45);

INSERT OR IGNORE INTO orders (order_id, date, retailer_id, approved, status, total_amount) VALUES
(1, '2026-12-15', 2, 1, 1, 4780.15),
(2, '2026-12-18', 4, 1, 1, 5119.50),
(3, '2026-12-21', 1, 1, 1, 8891.68),
(4, '2026-12-24', 5, 1, 1, 7888.96),
(5, '2026-12-27', 5, 1, 1, 8919.88),
(6, '2026-12-29', 1, 0, 0, 50.01);

INSERT OR IGNORE INTO order_items (order_items_id, order_id, pro_id, quantity) VALUES
(1, 1, 1, 20),
(2, 1, 2, 15),
(3, 1, 5, 10),
(4, 1, 8, 5),
(5, 1, 10, 8),
(6, 1, 11, 10),
(7, 1, 13, 2),
(8, 1, 15, 3),
(9, 2, 4, 20),
(10, 2, 5, 5),
(11, 2, 7, 10),
(12, 2, 9, 10),
(13, 2, 12, 6),
(14, 2, 14, 5),
(15, 3, 1, 2),
(16, 3, 2, 4),
(17, 3, 3, 3),
(18, 3, 4, 8),
(19, 3, 5, 10),
(20, 3, 6, 12),
(21, 3, 8, 4),
(22, 3, 11, 10),
(23, 3, 13, 3),
(24, 3, 14, 5),
(25, 3, 15, 6),
(26, 4, 2, 12),
(27, 4, 4, 30),
(28, 4, 8, 4),
(29, 4, 11, 20),
(30, 4, 14, 8),
(31, 5, 1, 1),
(32, 5, 2, 3),
(33, 5, 3, 5),
(34, 5, 4, 15),
(35, 5, 6, 30),
(36, 5, 8, 45),
(37, 5, 12, 20),
(38, 5, 14, 5),
(39, 6, 1, 1),
(40, 6, 2, 2);

INSERT OR IGNORE INTO invoice (invoice_id, order_id, retailer_id, dist_id, date, total_amount, comments) VALUES
(1, 2, 4, 3, '2026-12-19', 5119.50, 'Delivered on morning route'),
(2, 1, 2, 5, '2026-12-16', 4780.15, 'Standard bakery dispatch'),
(3, 3, 1, 1, '2026-12-22', 8891.68, 'Priority morning delivery'),
(4, 4, 5, 4, '2026-12-25', 7888.96, 'Festival stock dispatch'),
(5, 5, 5, 1, '2026-12-28', 8919.88, 'Scheduled weekly restock');

INSERT OR IGNORE INTO invoice_items (invoice_items_id, invoice_id, product_id, quantity) VALUES
(1, 1, 4, 20),
(2, 1, 5, 5),
(3, 1, 7, 10),
(4, 1, 9, 10),
(5, 1, 12, 6),
(6, 1, 14, 5),
(7, 2, 1, 20),
(8, 2, 2, 15),
(9, 2, 5, 10),
(10, 2, 8, 5),
(11, 2, 10, 8),
(12, 2, 11, 10),
(13, 2, 13, 2),
(14, 2, 15, 3),
(15, 3, 1, 2),
(16, 3, 2, 4),
(17, 3, 3, 3),
(18, 3, 4, 8),
(19, 3, 5, 10),
(20, 3, 6, 12),
(21, 3, 8, 4),
(22, 3, 11, 10),
(23, 3, 13, 3),
(24, 3, 14, 5),
(25, 3, 15, 6),
(26, 4, 2, 12),
(27, 4, 4, 30),
(28, 4, 8, 4),
(29, 4, 11, 20),
(30, 4, 14, 8),
(31, 5, 1, 1),
(32, 5, 2, 3),
(33, 5, 3, 5),
(34, 5, 4, 15),
(35, 5, 6, 30),
(36, 5, 8, 45),
(37, 5, 12, 20),
(38, 5, 14, 5);
