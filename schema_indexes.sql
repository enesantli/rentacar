CREATE TABLE IF NOT EXISTS users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','viewer') NOT NULL DEFAULT 'viewer',
  company_id VARCHAR(36) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customers (
  id INT PRIMARY KEY AUTO_INCREMENT,
  company_id VARCHAR(36) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS vehicles (
  id INT PRIMARY KEY AUTO_INCREMENT,
  company_id VARCHAR(36) NOT NULL,
  plate VARCHAR(32) NOT NULL,
  brand VARCHAR(64) NULL,
  model VARCHAR(64) NULL
);

CREATE TABLE IF NOT EXISTS rentals (
  id INT PRIMARY KEY AUTO_INCREMENT,
  company_id VARCHAR(36) NOT NULL,
  rental_date DATETIME NOT NULL,
  return_date DATETIME NULL,
  vehicle_id INT NOT NULL,
  customer_id INT NOT NULL,
  days INT NOT NULL DEFAULT 1,
  total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00
);

CREATE INDEX idx_users_company        ON users(company_id);
CREATE INDEX idx_users_role           ON users(role);
CREATE INDEX idx_customers_company    ON customers(company_id);
CREATE INDEX idx_customers_fullname   ON customers(full_name);
CREATE INDEX idx_vehicles_company     ON vehicles(company_id);
CREATE INDEX idx_vehicles_plate       ON vehicles(plate);
CREATE INDEX idx_vehicles_brand       ON vehicles(brand);
CREATE INDEX idx_vehicles_model       ON vehicles(model);
CREATE INDEX idx_rentals_company      ON rentals(company_id);
CREATE INDEX idx_rentals_rental_date  ON rentals(rental_date);
CREATE INDEX idx_rentals_vehicle_date ON rentals(vehicle_id, rental_date);
CREATE INDEX idx_rentals_customer_date ON rentals(customer_id, rental_date);
