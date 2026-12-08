-- SmartStay Hotel Management System - schema + sample data
-- Compatible with MySQL 5.7+/8 and MariaDB 10.x (InfinityFree).
--
-- LOCAL (XAMPP): the two lines below create/select the database.
-- INFINITYFREE: you cannot create databases with SQL. Create it in the control panel,
--               DELETE the next two lines, select your database in phpMyAdmin, then Import.

CREATE DATABASE IF NOT EXISTS hotel_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_management;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS food_order_items, food_orders, checkouts, checkins, payments, bookings, rooms, room_types, staff, customers, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  phone VARCHAR(20) NOT NULL,
  address VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_customers_user (user_id),
  CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  position VARCHAR(80) NOT NULL DEFAULT 'Front Desk',
  phone VARCHAR(20) DEFAULT NULL,
  hired_on DATE DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_staff_user (user_id),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE room_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uq_room_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL,
  room_type_id INT UNSIGNED NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  capacity TINYINT UNSIGNED NOT NULL DEFAULT 2,
  description TEXT,
  facilities VARCHAR(255) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rooms_number (room_number),
  KEY idx_rooms_type (room_type_id),
  KEY idx_rooms_status (status),
  CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  guests TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nights SMALLINT UNSIGNED NOT NULL,
  price_per_night DECIMAL(10,2) NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  status ENUM('pending','confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'pending',
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_bookings_overlap (room_id, status, check_in, check_out),
  KEY idx_bookings_customer (customer_id),
  KEY idx_bookings_dates (check_in, check_out),
  CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('cash','upi','card','bank_transfer') NOT NULL,
  transaction_ref VARCHAR(60) DEFAULT NULL,
  status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  paid_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_payments_booking (booking_id),
  KEY idx_payments_customer (customer_id),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE checkins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  checked_in_at DATETIME NOT NULL,
  handled_by INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY uq_checkins_booking (booking_id),
  CONSTRAINT fk_checkins_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_checkins_user FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE checkouts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  checked_out_at DATETIME NOT NULL,
  final_amount DECIMAL(10,2) NOT NULL,
  balance_due DECIMAL(10,2) NOT NULL DEFAULT 0,
  handled_by INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY uq_checkouts_booking (booking_id),
  CONSTRAINT fk_checkouts_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_checkouts_user FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','preparing','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  payment_method ENUM('cash','upi','card','bank_transfer') DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  paid_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_food_orders_booking (booking_id),
  KEY idx_food_orders_customer (customer_id),
  KEY idx_food_orders_status (status),
  CONSTRAINT fk_food_orders_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
  CONSTRAINT fk_food_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_food_orders_paid_by FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE food_order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  item_name VARCHAR(100) NOT NULL,
  quantity TINYINT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  KEY idx_food_order_items_order (order_id),
  CONSTRAINT fk_food_order_items_order FOREIGN KEY (order_id) REFERENCES food_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Sample data ----------
INSERT INTO room_types (name, description) VALUES
('Single Room','Compact, quiet room for solo travellers'),
('Double Room','Comfortable room with a queen bed'),
('Deluxe Room','Spacious room with city view and premium amenities'),
('Suite Room','Separate living area, king bed and luxury bath'),
('Family Room','Large room for families with extra beds');

INSERT INTO rooms (room_number, room_type_id, price_per_night, capacity, description, facilities, status) VALUES
('101',1,1800.00,1,'Cosy single room with work desk and garden view.','Wi-Fi, AC, TV, Work Desk','available'),
('102',1,1800.00,1,'Quiet single room on the ground floor.','Wi-Fi, AC, TV, Tea Maker','available'),
('201',2,2800.00,2,'Queen bed room with a balcony.','Wi-Fi, AC, TV, Balcony, Mini Fridge','available'),
('202',2,2800.00,2,'Bright double room with seating nook.','Wi-Fi, AC, TV, Mini Fridge','available'),
('203',2,2900.00,3,'Double room with extra sofa bed.','Wi-Fi, AC, TV, Sofa Bed','available'),
('301',3,4200.00,2,'Deluxe room with city skyline view.','Wi-Fi, AC, Smart TV, Bathtub, Mini Bar','available'),
('302',3,4200.00,3,'Deluxe corner room with floor-to-ceiling windows.','Wi-Fi, AC, Smart TV, Bathtub, Mini Bar','available'),
('401',4,7500.00,4,'Luxury suite with separate lounge and king bed.','Wi-Fi, AC, Smart TV, Lounge, Jacuzzi, Complimentary Breakfast','available'),
('402',4,8200.00,4,'Presidential-style suite with private balcony.','Wi-Fi, AC, Smart TV, Lounge, Jacuzzi, Butler Service','available'),
('501',5,5600.00,5,'Family room with two beds and kids area.','Wi-Fi, AC, TV, Extra Beds, Mini Fridge','available'),
('502',5,5600.00,6,'Large family room, connecting door available.','Wi-Fi, AC, TV, Extra Beds, Mini Fridge','maintenance');

-- NOTE: user accounts (admin/staff/demo customer) are created by install.php using PHP's
-- password_hash(), so no password hash is stored in this file.
