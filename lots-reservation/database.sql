CREATE DATABASE lots_db;
USE lots_db;

-- USERS
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    password VARCHAR(255)
);

INSERT INTO users(username,password)
VALUES ('admin', MD5('admin123'));


-- LOTS
CREATE TABLE lots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lot_no VARCHAR(20),
    block_no VARCHAR(20),
    area DECIMAL(10,2),
    price DECIMAL(10,2),
    status ENUM('AVAILABLE','FOR APPROVAL','RESERVED') DEFAULT 'AVAILABLE',
    buyer_name VARCHAR(150),
    buyer_contact VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- SAMPLE DATA
INSERT INTO lots(lot_no,block_no,area,price) VALUES
('1','A',100,500000),
('2','A',120,600000),
('3','A',90,450000),
('4','B',150,750000);