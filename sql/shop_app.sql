CREATE TABLE IF NOT EXISTS shop_accounts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','seller','admin','courier') NOT NULL DEFAULT 'customer', active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS shop_app_sessions (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 account_id INT UNSIGNED NOT NULL, expires DATETIME NOT NULL,
 INDEX (expires), FOREIGN KEY (account_id) REFERENCES shop_accounts(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shop_app_orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, buyer_id INT UNSIGNED NOT NULL,
 courier_id INT UNSIGNED NULL, product_id INT UNSIGNED NOT NULL, product_name VARCHAR(180) NOT NULL,
 quantity INT UNSIGNED NOT NULL, unit_price DECIMAL(12,2) NOT NULL, currency VARCHAR(12) NOT NULL,
 address VARCHAR(500) NOT NULL, phone VARCHAR(32) NOT NULL,
 status ENUM('placed','assigned','collected','out_for_delivery','delivered') NOT NULL DEFAULT 'placed',
 feedback VARCHAR(1000) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX (buyer_id,id), INDEX (courier_id,id), FOREIGN KEY (buyer_id) REFERENCES shop_accounts(id), FOREIGN KEY (courier_id) REFERENCES shop_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS shop_app_tracking (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL,
 status VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX (order_id,id), FOREIGN KEY (order_id) REFERENCES shop_app_orders(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS shop_app_threads (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, buyer_id INT UNSIGNED NOT NULL,
 subject VARCHAR(180) NOT NULL, kind ENUM('product','report') NOT NULL,
 FOREIGN KEY (buyer_id) REFERENCES shop_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS shop_app_messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, thread_id INT UNSIGNED NOT NULL,
 author_id INT UNSIGNED NOT NULL, body VARCHAR(2000) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX (thread_id,id), FOREIGN KEY (thread_id) REFERENCES shop_app_threads(id), FOREIGN KEY (author_id) REFERENCES shop_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS shop_app_limits (
 bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, window_id INT UNSIGNED NOT NULL,
 hits INT UNSIGNED NOT NULL DEFAULT 1, PRIMARY KEY (bucket,window_id), INDEX (window_id)
) ENGINE=InnoDB;
