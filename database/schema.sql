CREATE DATABASE IF NOT EXISTS ecommerce_platform;
USE ecommerce_platform;

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    subdomain VARCHAR(100) UNIQUE NOT NULL,
    custom_domain VARCHAR(255) UNIQUE NULL,
    status ENUM('active', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'client') NOT NULL DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Insert a test tenant for your local development
INSERT INTO clients (id, name, subdomain, custom_domain, status) 
VALUES (1, 'Test Shop', 'client1', NULL, 'active')
ON DUPLICATE KEY UPDATE name=name;

-- Insert seed users (Password: admin123)
-- bcrypt hash for 'admin123': $2y$10$P2e.yJ3f3kFkZ7P5P5fDk.mYk4Uo/Xy7K8h4l8s5w8o2s8q8t7e2q
INSERT INTO users (client_id, email, password_hash, role)
VALUES 
(NULL, 'superadmin@platform.com', '$2y$10$P2e.yJ3f3kFkZ7P5P5fDk.mYk4Uo/Xy7K8h4l8s5w8o2s8q8t7e2q', 'super_admin'),
(NULL, 'client_nostore@platform.com', '$2y$10$P2e.yJ3f3kFkZ7P5P5fDk.mYk4Uo/Xy7K8h4l8s5w8o2s8q8t7e2q', 'client'),
(1, 'client_withstore@platform.com', '$2y$10$P2e.yJ3f3kFkZ7P5P5fDk.mYk4Uo/Xy7K8h4l8s5w8o2s8q8t7e2q', 'client')
ON DUPLICATE KEY UPDATE email=email;
