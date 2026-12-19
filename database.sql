CREATE DATABASE IF NOT EXISTS travelmate_guides CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelmate_guides;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS Guide_Booking,Guide_Availability,Guide_Language,Guide_Profile,Trip_Member,Trip,User;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE User(user_id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,email VARCHAR(150) UNIQUE NOT NULL,password_hash VARCHAR(255) NOT NULL,role ENUM('traveller','tour_guide') NOT NULL) ENGINE=InnoDB;
CREATE TABLE Trip(trip_id INT AUTO_INCREMENT PRIMARY KEY,trip_name VARCHAR(150) NOT NULL,start_date DATE NOT NULL,end_date DATE NOT NULL,estimated_budget DECIMAL(12,2) DEFAULT 0,CHECK(end_date>=start_date)) ENGINE=InnoDB;
CREATE TABLE Trip_Member(trip_id INT NOT NULL,user_id INT NOT NULL,member_role ENUM('owner','member') DEFAULT 'member',invite_status ENUM('invited','accepted','declined') DEFAULT 'accepted',PRIMARY KEY(trip_id,user_id),FOREIGN KEY(trip_id) REFERENCES Trip(trip_id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES User(user_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE Guide_Profile(user_id INT PRIMARY KEY,bio TEXT,base_district VARCHAR(100) NOT NULL,daily_fee DECIMAL(10,2) NOT NULL,FOREIGN KEY(user_id) REFERENCES User(user_id) ON DELETE CASCADE,CHECK(daily_fee>=0)) ENGINE=InnoDB;
CREATE TABLE Guide_Language(user_id INT NOT NULL,language VARCHAR(60) NOT NULL,PRIMARY KEY(user_id,language),FOREIGN KEY(user_id) REFERENCES Guide_Profile(user_id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE Guide_Availability(availability_id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,available_from DATE NOT NULL,available_to DATE NOT NULL,FOREIGN KEY(user_id) REFERENCES Guide_Profile(user_id) ON DELETE CASCADE,CHECK(available_to>=available_from)) ENGINE=InnoDB;
CREATE TABLE Guide_Booking(booking_id INT AUTO_INCREMENT PRIMARY KEY,trip_id INT NOT NULL,guide_id INT NOT NULL,requested_by INT NOT NULL,start_date DATE NOT NULL,end_date DATE NOT NULL,agreed_fee DECIMAL(10,2) NOT NULL,status ENUM('requested','accepted','rejected','cancelled') DEFAULT 'requested',requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(trip_id) REFERENCES Trip(trip_id) ON DELETE CASCADE,FOREIGN KEY(guide_id) REFERENCES Guide_Profile(user_id) ON DELETE CASCADE,FOREIGN KEY(requested_by) REFERENCES User(user_id) ON DELETE CASCADE,CHECK(end_date>=start_date),CHECK(agreed_fee>=0)) ENGINE=InnoDB;
INSERT INTO User(user_id,name,email,password_hash,role) VALUES
(1,'Demo Traveller','traveller@travelmate.test','demo','traveller'),
(2,'Coxs Bazar Guide','guide1@travelmate.test','demo','tour_guide'),
(3,'Sylhet Guide','guide2@travelmate.test','demo','tour_guide');
INSERT INTO Trip VALUES(1,'Coxs Bazar Group Trip','2027-01-10','2027-01-13',25000),(2,'Sylhet Nature Trip','2027-02-05','2027-02-08',18000);
INSERT INTO Trip_Member VALUES(1,1,'owner','accepted'),(2,1,'owner','accepted');
INSERT INTO Guide_Profile VALUES(2,'Local guide for beaches and nearby attractions.','Coxs Bazar',2500),(3,'Experienced guide for tea gardens and nature spots.','Sylhet',2000);
INSERT INTO Guide_Language VALUES(2,'Bangla'),(2,'English'),(3,'Bangla'),(3,'English');
INSERT INTO Guide_Availability(user_id,available_from,available_to) VALUES(2,'2027-01-01','2027-01-31'),(3,'2027-02-01','2027-02-28');
