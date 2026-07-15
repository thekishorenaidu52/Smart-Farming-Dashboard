-- MySQL schema for Smart Farming backend equivalent to the original MongoDB collections

CREATE DATABASE IF NOT EXISTS smart_farming_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_farming_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','operator','user') NOT NULL DEFAULT 'operator',
    status ENUM('Active','Disabled') NOT NULL DEFAULT 'Active',
    reset_password_token VARCHAR(255) DEFAULT NULL,
    reset_password_expire DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS farms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    location VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    size DECIMAL(10,2) NOT NULL,
    crop_type VARCHAR(255) NOT NULL,
    farm_id INT DEFAULT NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (farm_id) REFERENCES farms(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS sensors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sensor_id VARCHAR(255) NOT NULL UNIQUE,
    type ENUM('Moisture','Temperature','Humidity','Light','Other') NOT NULL,
    assigned_field_id INT DEFAULT NULL,
    min_threshold DOUBLE DEFAULT NULL,
    max_threshold DOUBLE DEFAULT NULL,
    status ENUM('Enabled','Disabled') NOT NULL DEFAULT 'Enabled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_field_id) REFERENCES fields(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    condition_field VARCHAR(255) NOT NULL,
    operator ENUM('<','>','=','<=','>=') NOT NULL,
    condition_value DOUBLE NOT NULL,
    action VARCHAR(255) NOT NULL,
    duration INT DEFAULT NULL,
    mode ENUM('Manual','Auto') NOT NULL DEFAULT 'Manual',
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action_type ENUM('Create','Update','Delete','System') NOT NULL,
    entity VARCHAR(255) NOT NULL,
    entity_id VARCHAR(255),
    description TEXT,
    user VARCHAR(255) NOT NULL,
    timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type ENUM('Sensor Config','Rule Preset','Field Layout','Alert Config','Report Setup','Task Chain','Other') NOT NULL,
    config JSON NOT NULL,
    description TEXT,
    created_by VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_id VARCHAR(255) NOT NULL UNIQUE,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    is_irrigation_on TINYINT(1) NOT NULL DEFAULT 0,
    auto_mode TINYINT(1) NOT NULL DEFAULT 0,
    location VARCHAR(255) DEFAULT NULL,
    total_water_usage DOUBLE NOT NULL DEFAULT 0,
    last_run_duration INT NOT NULL DEFAULT 0,
    last_updated TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chemicals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type ENUM('Pesticide','Fertilizer','Herbicide','Fungicide','Other') NOT NULL,
    quantity DOUBLE NOT NULL,
    unit ENUM('L','ml','kg','g','bags','bottles') NOT NULL,
    expiry_date DATE NOT NULL,
    supplier VARCHAR(255) DEFAULT NULL,
    hazard_level ENUM('Low','Medium','High','Extreme') NOT NULL DEFAULT 'Low',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
