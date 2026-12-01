-- ============================================================
-- AK Computers - Database schema
-- Import this file first in phpMyAdmin, then import seed.sql.
-- ============================================================

CREATE DATABASE IF NOT EXISTS pc_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pc_shop;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  role ENUM('customer','admin') DEFAULT 'customer',
  is_blocked TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  slug VARCHAR(50) NOT NULL UNIQUE,
  build_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE components (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  brand VARCHAR(60),
  price DECIMAL(10,2) NOT NULL,
  stock INT DEFAULT 0,
  image VARCHAR(255),
  description TEXT,
  socket VARCHAR(20),
  ram_type VARCHAR(10),
  form_factor VARCHAR(10),
  tdp INT DEFAULT 0,
  wattage INT DEFAULT 0,
  gpu_length_mm INT DEFAULT 0,
  cooler_height_mm INT DEFAULT 0,
  storage_interface VARCHAR(20),
  specs_json JSON,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE builds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  name VARCHAR(100) NOT NULL,
  total_price DECIMAL(10,2) DEFAULT 0,
  total_wattage INT DEFAULT 0,
  share_token VARCHAR(40) UNIQUE,
  is_prebuilt TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE build_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  build_id INT NOT NULL,
  component_id INT NOT NULL,
  quantity INT DEFAULT 1,
  FOREIGN KEY (build_id) REFERENCES builds(id) ON DELETE CASCADE,
  FOREIGN KEY (component_id) REFERENCES components(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  component_id INT NULL,
  build_id INT NULL,
  quantity INT DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','confirmed','shipped','delivered','cancelled') DEFAULT 'pending',
  payment_method ENUM('cod','online') DEFAULT 'cod',
  payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
  shipping_name VARCHAR(100),
  shipping_phone VARCHAR(20),
  shipping_address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  component_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (component_id) REFERENCES components(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- ============================================================
-- AK Computers - Sample data
-- Import AFTER schema.sql. Safe for a fresh database.
-- ============================================================
USE pc_shop;

-- ------------------------------------------------------------
-- Users (passwords: Admin@123, Customer@123)
-- ------------------------------------------------------------
INSERT INTO users (id, name, email, password_hash, phone, role, is_blocked) VALUES
(1, 'Shop Admin', 'admin@pcshop.com', '$2y$12$Q7icHW2qDxD.Lip2PJ016uaD53Oc1C6HfyxzBA2denY.DKg5OZ2sC', '9999999999', 'admin', 0),
(2, 'Amit Kumar', 'amit@example.com', '$2y$12$BBo6L8jTKS5zipjw85AwvOW6IkkL0cy2Giz.XY3iL5b55jGKrQWiy', '9876543210', 'customer', 0),
(3, 'Priya Sharma', 'priya@example.com', '$2y$12$BBo6L8jTKS5zipjw85AwvOW6IkkL0cy2Giz.XY3iL5b55jGKrQWiy', '9123456780', 'customer', 0);

-- ------------------------------------------------------------
-- Categories (builder steps 1 to 8)
-- ------------------------------------------------------------
INSERT INTO categories (id, name, slug, build_order) VALUES
(1, 'CPU', 'cpu', 1),
(2, 'Motherboard', 'motherboard', 2),
(3, 'RAM', 'ram', 3),
(4, 'GPU', 'gpu', 4),
(5, 'Storage', 'storage', 5),
(6, 'PSU', 'psu', 6),
(7, 'Case', 'case', 7),
(8, 'Cooler', 'cooler', 8);

-- ------------------------------------------------------------
-- Components
-- image = local category photo from assets/images so the site works without internet
-- ------------------------------------------------------------
INSERT INTO components
(id, category_id, name, brand, price, stock, image, description, socket, ram_type, form_factor, tdp, wattage, gpu_length_mm, cooler_height_mm, storage_interface, specs_json, is_active) VALUES

-- CPUs
(1, 1, 'AMD Ryzen 5 7600X', 'AMD', 22000.00, 8, 'assets/images/cpu.jpg', '6-core AM5 gaming processor with strong single-core speed.', 'AM5', NULL, NULL, 105, 0, 0, 0, NULL, '{"cores":"6","threads":"12","boost":"5.3 GHz"}', 1),
(2, 1, 'AMD Ryzen 7 5800X', 'AMD', 19500.00, 5, 'assets/images/cpu.jpg', '8-core AM4 processor for gaming and productivity.', 'AM4', NULL, NULL, 105, 0, 0, 0, NULL, '{"cores":"8","threads":"16","boost":"4.7 GHz"}', 1),
(3, 1, 'Intel Core i5-14600K', 'Intel', 26500.00, 6, 'assets/images/cpu.jpg', '14-core LGA1700 processor for high FPS gaming.', 'LGA1700', NULL, NULL, 125, 0, 0, 0, NULL, '{"cores":"14","threads":"20","boost":"5.3 GHz"}', 1),
(4, 1, 'AMD Ryzen 5 5600', 'AMD', 12500.00, 12, 'assets/images/cpu.jpg', 'Popular 6-core AM4 CPU for budget gaming builds.', 'AM4', NULL, NULL, 65, 0, 0, 0, NULL, '{"cores":"6","threads":"12","boost":"4.4 GHz"}', 1),
(5, 1, 'Intel Core i3-14100F', 'Intel', 10500.00, 0, 'assets/images/cpu.jpg', 'Entry level LGA1700 CPU. Currently out of stock.', 'LGA1700', NULL, NULL, 58, 0, 0, 0, NULL, '{"cores":"4","threads":"8","boost":"4.7 GHz"}', 1),

-- Motherboards
(6, 2, 'ASUS TUF Gaming B650-PLUS WiFi', 'ASUS', 16500.00, 7, 'assets/images/motherboard.jpg', 'AM5 ATX board with DDR5 support and WiFi.', 'AM5', 'DDR5', 'ATX', 0, 0, 0, 0, NULL, '{"wifi":"Yes","m2":"2 slots"}', 1),
(7, 2, 'MSI B550-A PRO', 'MSI', 9500.00, 9, 'assets/images/motherboard.jpg', 'Reliable AM4 ATX board with DDR4 memory.', 'AM4', 'DDR4', 'ATX', 0, 0, 0, 0, NULL, '{"wifi":"No","m2":"2 slots"}', 1),
(8, 2, 'Gigabyte Z790 DS3H', 'Gigabyte', 18500.00, 4, 'assets/images/motherboard.jpg', 'LGA1700 ATX board with DDR5 and strong VRM.', 'LGA1700', 'DDR5', 'ATX', 0, 0, 0, 0, NULL, '{"wifi":"No","m2":"4 slots"}', 1),
(9, 2, 'ASRock B550M Pro4', 'ASRock', 7500.00, 11, 'assets/images/motherboard.jpg', 'Compact AM4 mATX board for small cases.', 'AM4', 'DDR4', 'mATX', 0, 0, 0, 0, NULL, '{"wifi":"No","m2":"2 slots"}', 1),
(10, 2, 'MSI PRO B760M-A WiFi', 'MSI', 11500.00, 6, 'assets/images/motherboard.jpg', 'LGA1700 mATX board with DDR4 and WiFi.', 'LGA1700', 'DDR4', 'mATX', 0, 0, 0, 0, NULL, '{"wifi":"Yes","m2":"2 slots"}', 1),

-- RAM
(11, 3, 'Corsair Vengeance 16GB (2x8GB) DDR4 3200', 'Corsair', 3200.00, 20, 'assets/images/ram.jpg', 'Dual channel DDR4 memory kit.', NULL, 'DDR4', NULL, 0, 0, 0, 0, NULL, '{"capacity":"16GB","speed":"3200 MHz"}', 1),
(12, 3, 'G.Skill Trident Z5 32GB (2x16GB) DDR5 6000', 'G.Skill', 9500.00, 8, 'assets/images/ram.jpg', 'High speed DDR5 kit for gaming and editing.', NULL, 'DDR5', NULL, 0, 0, 0, 0, NULL, '{"capacity":"32GB","speed":"6000 MHz"}', 1),
(13, 3, 'Kingston Fury Beast 16GB DDR5 5200', 'Kingston', 4800.00, 14, 'assets/images/ram.jpg', 'Single stick DDR5 memory, upgradeable later.', NULL, 'DDR5', NULL, 0, 0, 0, 0, NULL, '{"capacity":"16GB","speed":"5200 MHz"}', 1),
(14, 3, 'Crucial Pro 32GB (2x16GB) DDR4 3600', 'Crucial', 6200.00, 10, 'assets/images/ram.jpg', 'Fast DDR4 kit with low profile heat spreader.', NULL, 'DDR4', NULL, 0, 0, 0, 0, NULL, '{"capacity":"32GB","speed":"3600 MHz"}', 1),

-- GPUs
(15, 4, 'NVIDIA GeForce RTX 4060 8GB', 'NVIDIA', 31500.00, 6, 'assets/images/gpu.jpg', 'Efficient 1080p gaming graphics card.', NULL, NULL, NULL, 115, 0, 245, 0, NULL, '{"vram":"8GB","resolution":"1080p"}', 1),
(16, 4, 'AMD Radeon RX 7600 8GB', 'AMD', 27500.00, 5, 'assets/images/gpu.jpg', 'Compact 1080p card with strong raster performance.', NULL, NULL, NULL, 165, 0, 204, 0, NULL, '{"vram":"8GB","resolution":"1080p"}', 1),
(17, 4, 'NVIDIA GeForce RTX 4070 12GB', 'NVIDIA', 58000.00, 3, 'assets/images/gpu.jpg', '1440p gaming and creator graphics card.', NULL, NULL, NULL, 200, 0, 244, 0, NULL, '{"vram":"12GB","resolution":"1440p"}', 1),
(18, 4, 'Zotac GTX 1650 4GB', 'Zotac', 14500.00, 9, 'assets/images/gpu.jpg', 'Low power card for budget builds.', NULL, NULL, NULL, 75, 0, 160, 0, NULL, '{"vram":"4GB","resolution":"1080p"}', 1),

-- Storage
(19, 5, 'Samsung 870 EVO 1TB SATA SSD', 'Samsung', 5200.00, 15, 'assets/images/storage.jpg', 'Fast and reliable 2.5 inch SATA SSD.', NULL, NULL, NULL, 0, 0, 0, 0, 'SATA', '{"capacity":"1TB","type":"SATA SSD"}', 1),
(20, 5, 'WD Black SN770 1TB NVMe', 'Western Digital', 6500.00, 12, 'assets/images/storage.jpg', 'PCIe 4.0 NVMe SSD for quick load times.', NULL, NULL, NULL, 0, 0, 0, 0, 'NVMe', '{"capacity":"1TB","type":"NVMe SSD"}', 1),
(21, 5, 'Crucial P3 2TB NVMe', 'Crucial', 9800.00, 7, 'assets/images/storage.jpg', 'Affordable high capacity NVMe storage.', NULL, NULL, NULL, 0, 0, 0, 0, 'NVMe', '{"capacity":"2TB","type":"NVMe SSD"}', 1),
(22, 5, 'Seagate BarraCuda 2TB HDD', 'Seagate', 4200.00, 18, 'assets/images/storage.jpg', 'Large storage drive for files and backups.', NULL, NULL, NULL, 0, 0, 0, 0, 'SATA', '{"capacity":"2TB","type":"HDD"}', 1),

-- PSUs
(23, 6, 'Corsair CV450 450W', 'Corsair', 3200.00, 10, 'assets/images/psu.jpg', '80 Plus Bronze certified 450 watt power supply.', NULL, NULL, NULL, 0, 450, 0, 0, NULL, '{"rating":"80+ Bronze","modular":"No"}', 1),
(24, 6, 'Cooler Master MWE 550W', 'Cooler Master', 3900.00, 8, 'assets/images/psu.jpg', 'Quiet 550 watt PSU for everyday gaming PCs.', NULL, NULL, NULL, 0, 550, 0, 0, NULL, '{"rating":"80+ White","modular":"No"}', 1),
(25, 6, 'MSI MAG A650BN 650W', 'MSI', 5200.00, 6, 'assets/images/psu.jpg', '650 watt PSU with good headroom for mid-range GPUs.', NULL, NULL, NULL, 0, 650, 0, 0, NULL, '{"rating":"80+ Bronze","modular":"No"}', 1),
(26, 6, 'Corsair RM850x 850W', 'Corsair', 10500.00, 4, 'assets/images/psu.jpg', 'Fully modular 850 watt PSU for high-end builds.', NULL, NULL, NULL, 0, 850, 0, 0, NULL, '{"rating":"80+ Gold","modular":"Full"}', 1),

-- Cases
(27, 7, 'NZXT H5 Flow', 'NZXT', 6200.00, 7, 'assets/images/case.jpg', 'ATX mid tower with airflow front panel.', NULL, NULL, 'ATX', 0, 0, 365, 165, NULL, '{"type":"Mid Tower","fans":"2 included"}', 1),
(28, 7, 'Cooler Master NR200P', 'Cooler Master', 5800.00, 5, 'assets/images/case.jpg', 'Small ITX case with tempered glass panel.', NULL, NULL, 'ITX', 0, 0, 330, 155, NULL, '{"type":"Mini ITX","fans":"None included"}', 1),
(29, 7, 'Fractal Design Meshify C', 'Fractal', 7100.00, 6, 'assets/images/case.jpg', 'Airflow focused ATX case with mesh front.', NULL, NULL, 'ATX', 0, 0, 355, 172, NULL, '{"type":"Mid Tower","fans":"2 included"}', 1),
(30, 7, 'DeepCool MATREXX 40', 'DeepCool', 3800.00, 9, 'assets/images/case.jpg', 'Budget mATX case with tempered glass side.', NULL, NULL, 'mATX', 0, 0, 300, 160, NULL, '{"type":"Micro Tower","fans":"1 included"}', 1),

-- Coolers
(31, 8, 'DeepCool AK400', 'DeepCool', 3200.00, 12, 'assets/images/cooler.jpg', 'Single tower air cooler for most CPUs.', 'AM4,AM5,LGA1700', NULL, NULL, 0, 0, 0, 155, NULL, '{"type":"Air","fan":"120mm"}', 1),
(32, 8, 'Cooler Master Hyper 212', 'Cooler Master', 2800.00, 10, 'assets/images/cooler.jpg', 'Classic tower air cooler with wide socket support.', 'AM4,LGA1700', NULL, NULL, 0, 0, 0, 159, NULL, '{"type":"Air","fan":"120mm"}', 1),
(33, 8, 'Noctua NH-D15', 'Noctua', 8900.00, 4, 'assets/images/cooler.jpg', 'Premium dual tower air cooler for high TDP CPUs.', 'AM4,AM5,LGA1700', NULL, NULL, 0, 0, 0, 165, NULL, '{"type":"Air","fan":"2x140mm"}', 1),
(34, 8, 'AMD Wraith Stealth', 'AMD', 900.00, 20, 'assets/images/cooler.jpg', 'Simple low profile cooler for AM4 CPUs.', 'AM4', NULL, NULL, 0, 0, 0, 70, NULL, '{"type":"Stock","fan":"90mm"}', 1);

-- ------------------------------------------------------------
-- Two ready-made PCs shown on the home / prebuilt pages
-- ------------------------------------------------------------
INSERT INTO builds (id, user_id, name, total_price, total_wattage, share_token, is_prebuilt) VALUES
(1, NULL, 'Gaming Starter PC', 54000.00, 240, 'prebuiltgamingstarter', 1),
(2, NULL, 'Creator Pro PC', 141900.00, 405, 'prebuiltcreatorpro', 1);

INSERT INTO build_items (build_id, component_id, quantity) VALUES
(1, 4, 1), (1, 9, 1), (1, 11, 2), (1, 18, 1), (1, 19, 1), (1, 23, 1), (1, 30, 1), (1, 34, 1),
(2, 1, 1), (2, 6, 1), (2, 12, 2), (2, 17, 1), (2, 20, 1), (2, 26, 1), (2, 27, 1), (2, 31, 1);
