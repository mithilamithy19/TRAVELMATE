-- TRAVELMATE team database
-- Import this file in phpMyAdmin. It creates a separate database and does not modify `travelmate`.
CREATE DATABASE IF NOT EXISTS travelmate_team CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelmate_team;

CREATE TABLE IF NOT EXISTS users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trips (
  trip_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_name VARCHAR(150) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  estimated_budget DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_trip_dates CHECK (end_date >= start_date),
  CONSTRAINT fk_trips_creator FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip_members (
  trip_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  invite_status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'accepted',
  joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (trip_id,user_id),
  CONSTRAINT fk_tm_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
  CONSTRAINT fk_tm_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS destinations (
  destination_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id INT UNSIGNED NOT NULL,
  destination_name VARCHAR(120) NOT NULL,
  district VARCHAR(100) NOT NULL,
  division ENUM('Barishal','Chattogram','Dhaka','Khulna','Mymensingh','Rajshahi','Rangpur','Sylhet') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_destination_trip (destination_id,trip_id),
  KEY idx_destinations_trip (trip_id),
  CONSTRAINT fk_destinations_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
  event_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id INT UNSIGNED NOT NULL,
  destination_id INT UNSIGNED NOT NULL,
  activity VARCHAR(150) NOT NULL,
  event_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_events_trip_date (trip_id,event_date,start_time),
  CONSTRAINT chk_event_times CHECK (end_time > start_time),
  CONSTRAINT fk_events_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
  CONSTRAINT fk_events_destination_trip FOREIGN KEY (destination_id,trip_id)
    REFERENCES destinations(destination_id,trip_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
  expense_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trip_id INT UNSIGNED NOT NULL,
  paid_by_user_id INT UNSIGNED NOT NULL,
  category ENUM('food','transport','shopping','accommodation','guide','other') NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  expense_date DATE NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_expense_amount CHECK (amount > 0),
  KEY idx_expenses_trip_date (trip_id,expense_date),
  CONSTRAINT fk_expenses_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
  CONSTRAINT fk_expenses_payer FOREIGN KEY (paid_by_user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
