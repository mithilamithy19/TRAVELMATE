CREATE DATABASE IF NOT EXISTS travelmate_expense
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelmate_expense;

-- Minimal supporting tables for a standalone demonstration.
-- When your team combines the project, use the group's existing users/trips
-- tables and adapt the column names in index.php if they differ.
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trips (
    trip_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_name VARCHAR(150) NOT NULL,
    estimated_budget DECIMAL(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB;

-- Implements the proposal's M:N relationship between User and Trip.
CREATE TABLE IF NOT EXISTS trip_members (
    user_id INT NOT NULL,
    trip_id INT NOT NULL,
    PRIMARY KEY (user_id, trip_id),
    CONSTRAINT fk_tm_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_tm_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    paid_by_user_id INT NOT NULL,
    category ENUM('food','transport','shopping','accommodation') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    expense_date DATE NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_expense_amount CHECK (amount > 0),
    CONSTRAINT fk_expense_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
    CONSTRAINT fk_expense_payer FOREIGN KEY (paid_by_user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    INDEX idx_expenses_trip_date (trip_id, expense_date),
    INDEX idx_expenses_payer (paid_by_user_id)
) ENGINE=InnoDB;

-- Demo data. Run this section only once, or avoid duplicate sample rows.
INSERT IGNORE INTO users (user_id, name, email)
VALUES (1, 'Demo Traveller', 'demo@travelmate.test'),
       (2, 'Another Traveller', 'member2@travelmate.test');

INSERT IGNORE INTO trips (trip_id, trip_name, estimated_budget)
VALUES (1, 'Cox''s Bazar Trip', 20000.00),
       (2, 'Sylhet Weekend', 12000.00);

INSERT IGNORE INTO trip_members (user_id, trip_id)
VALUES (1,1), (2,1), (1,2);
