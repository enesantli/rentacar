schema_users.sql
CREATE TABLE IF NOT EXISTS users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','viewer') NOT NULL DEFAULT 'viewer',
  company_id VARCHAR(36) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_company ON users (company_id);
CREATE INDEX idx_users_role    ON users (role);

-- Örnek kullanıcı ekleme (şifre: admin123)
-- Aşağıdaki HASH'ı kendi PHP ortamınızda üretmeniz güvenlik açısından daha iyidir.
-- (Geçici olarak örnek veriyorum; prod'da değiştirin!)
INSERT INTO users (username, password_hash, role, company_id)
VALUES ('admin', '$2y$10$yW8mDqJq4t6f8lZ0tT7bUOxvi9wH8Ff5r3mBv8b7pGk7rQ7c5xCka', 'admin', '1');
-- Not: Bu hash PHP PASSWORD_DEFAULT ile "admin123" içindir. Prod'da kendi hash’ınızı üretin.
