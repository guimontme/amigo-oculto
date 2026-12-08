SET NAMES utf8mb4;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  reveal_date DATE NULL,
  price_min DECIMAL(10,2) NOT NULL,
  price_max DECIMAL(10,2) NOT NULL,
  drawn_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_price CHECK (price_min >= 0 AND price_max >= price_min)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DELIMITER //
CREATE TRIGGER admins_max_three BEFORE INSERT ON admins FOR EACH ROW
BEGIN
  IF (SELECT COUNT(*) FROM admins WHERE event_id = NEW.event_id) >= 3 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Limite de 3 administradores por evento';
  END IF;
END//
DELIMITER ;

CREATE TABLE participants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NULL,
  token CHAR(64) NOT NULL UNIQUE,
  -- Chaves do sorteio (preenchidas quando o participante cria o PIN):
  public_key VARBINARY(32) NULL,
  key_salt VARBINARY(16) NULL,
  enc_secret VARBINARY(128) NULL,      -- chave secreta cifrada com o PIN
  pin_failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  prefers_surprise TINYINT(1) NOT NULL DEFAULT 0,
  pref_min DECIMAL(10,2) NULL,
  pref_max DECIMAL(10,2) NULL,
  viewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE exclusions (
  giver_id INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (giver_id, receiver_id),
  FOREIGN KEY (giver_id) REFERENCES participants(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Somente texto cifrado. Nenhum código de admin lê esta tabela.
CREATE TABLE draw_results (
  participant_id INT UNSIGNED PRIMARY KEY,
  sealed VARBINARY(128) NOT NULL,
  recovery VARBINARY(128) NULL,        -- cópia cifrada com a APP_KEY do servidor
  FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wishlist_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  participant_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  notes VARCHAR(500) NULL,
  priority ENUM('alta','media','baixa') NOT NULL DEFAULT 'media',
  surprise TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wishlist_links (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id INT UNSIGNED NOT NULL,
  url VARCHAR(2000) NOT NULL,
  FOREIGN KEY (item_id) REFERENCES wishlist_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
