CREATE DATABASE IF NOT EXISTS personal_ledger;
USE personal_ledger;

CREATE TABLE transactions (
    id VARCHAR(36) PRIMARY KEY,
    person VARCHAR(255) NOT NULL,
    tx_date DATE NOT NULL,
    tx_type ENUM('lent', 'borrowed', 'owed-me', 'owe') NOT NULL,
    total DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payments (
    id VARCHAR(36) PRIMARY KEY,
    tx_id VARCHAR(36),
    amount DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    payment_date DATE NOT NULL,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tx_id) REFERENCES transactions(id) ON DELETE CASCADE
);