-- ============================================================
-- EVstore — Bike Showroom & Store Management System
-- Full schema + sample seed data
-- Import this file into a MySQL database named `evstore`
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- users (system login)
-- ------------------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username = naimatdev / password = naimat123
INSERT INTO users (username, password, full_name, role) VALUES
('naimatdev', '$2y$10$z5oI1djhBJG.zDvsmIcSx.3Kfu07cv3HhvJfJ7Y8t78XqNdjdLixe', 'Showroom Owner', 'admin');
-- ^ bcrypt hash of "naimat123", generated with PHP password_hash()

-- ------------------------------------------------------------
-- suppliers
-- ------------------------------------------------------------
CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  company_name VARCHAR(150),
  phone VARCHAR(30),
  address VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO suppliers (name, company_name, phone, address) VALUES
('Imran Malik', 'Atlas Honda Distributor', '0300-1234567', 'Main Boulevard, Karachi'),
('Zeeshan Traders', 'Yamaha Motors Pakistan', '0321-9876543', 'Sharah-e-Faisal, Karachi');

-- ------------------------------------------------------------
-- bikes (inventory / stock)
-- ------------------------------------------------------------
CREATE TABLE bikes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serial_no VARCHAR(20) NOT NULL UNIQUE,
  model_name VARCHAR(100) NOT NULL,
  brand VARCHAR(60) NOT NULL,
  color VARCHAR(40) NOT NULL,
  engine_number VARCHAR(60) NOT NULL UNIQUE,
  chassis_number VARCHAR(60) NOT NULL UNIQUE,
  purchase_price DECIMAL(12,2) NOT NULL,
  sale_price DECIMAL(12,2) NOT NULL,
  supplier_id INT NOT NULL,
  status ENUM('in_stock','sold') NOT NULL DEFAULT 'in_stock',
  purchase_date DATE NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- purchases (invoice) + purchase_items (line items)
-- ------------------------------------------------------------
CREATE TABLE purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(20) NOT NULL UNIQUE,
  supplier_id INT NOT NULL,
  purchase_date DATE NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes VARCHAR(255),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL,
  bike_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  FOREIGN KEY (bike_id) REFERENCES bikes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed: one purchase invoice with two bikes
INSERT INTO purchases (invoice_no, supplier_id, purchase_date, total_amount, notes) VALUES
('PUR-0001', 1, CURDATE() - INTERVAL 20 DAY, 460000, 'Opening stock purchase');

INSERT INTO bikes (serial_no, model_name, brand, color, engine_number, chassis_number, purchase_price, sale_price, supplier_id, status, purchase_date) VALUES
('BIKE-0001', 'CD 70', 'Honda', 'Red', 'ENG-CD70-001', 'CHS-CD70-001', 215000, 235000, 1, 'sold', CURDATE() - INTERVAL 20 DAY),
('BIKE-0002', 'YBR 125', 'Yamaha', 'Black', 'ENG-YBR125-001', 'CHS-YBR125-001', 245000, 268000, 2, 'in_stock', CURDATE() - INTERVAL 20 DAY),
('BIKE-0003', 'GS 150', 'Suzuki', 'Blue', 'ENG-GS150-001', 'CHS-GS150-001', 258000, 282000, 1, 'in_stock', CURDATE() - INTERVAL 10 DAY);

INSERT INTO purchase_items (purchase_id, bike_id, quantity, unit_price) VALUES
(1, 1, 1, 215000),
(1, 2, 1, 245000);

-- ------------------------------------------------------------
-- customers
-- ------------------------------------------------------------
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serial_no VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  cnic VARCHAR(20),
  address VARCHAR(255),
  guarantor_name VARCHAR(100),
  guarantor_phone VARCHAR(30),
  guarantor_cnic VARCHAR(20),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO customers (serial_no, full_name, phone, cnic, address) VALUES
('CUST-0001', 'Ahmed Raza', '0333-1112223', '42101-1234567-1', 'Gulshan-e-Iqbal, Karachi');

-- ------------------------------------------------------------
-- sales
-- ------------------------------------------------------------
CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_no VARCHAR(20) NOT NULL UNIQUE,
  bike_id INT NOT NULL,
  customer_id INT NOT NULL,
  sale_type ENUM('cash','installment') NOT NULL,
  sale_price DECIMAL(12,2) NOT NULL,
  profit DECIMAL(12,2) NOT NULL,
  sale_date DATE NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (bike_id) REFERENCES bikes(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO sales (sale_no, bike_id, customer_id, sale_type, sale_price, profit, sale_date) VALUES
('SALE-0001', 1, 1, 'installment', 240000, 25000, CURDATE() - INTERVAL 15 DAY);

-- ------------------------------------------------------------
-- installments + installment_payments
-- ------------------------------------------------------------
CREATE TABLE installments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL UNIQUE,
  total_amount DECIMAL(12,2) NOT NULL,
  advance_amount DECIMAL(12,2) NOT NULL,
  monthly_installment_amount DECIMAL(12,2) NOT NULL,
  total_months INT NOT NULL,
  start_date DATE NOT NULL,
  status ENUM('active','completed','defaulted') NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sale_id) REFERENCES sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE installment_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  installment_id INT NOT NULL,
  month_number INT NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  due_date DATE NOT NULL,
  paid_date DATE NULL,
  status ENUM('paid','pending','overdue') NOT NULL DEFAULT 'pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (installment_id) REFERENCES installments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO installments (sale_id, total_amount, advance_amount, monthly_installment_amount, total_months, start_date, status) VALUES
(1, 240000, 40000, 10000, 20, CURDATE() - INTERVAL 15 DAY, 'active');

-- 20 monthly payment rows; first 2 already paid, rest pending (one intentionally overdue for demo)
INSERT INTO installment_payments (installment_id, month_number, amount_paid, due_date, paid_date, status) VALUES
(1, 1, 10000, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 46 DAY, 'paid'),
(1, 2, 10000, CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 16 DAY, 'paid'),
(1, 3, 0, CURDATE() - INTERVAL 3 DAY, NULL, 'pending'),
(1, 4, 0, CURDATE() + INTERVAL 27 DAY, NULL, 'pending'),
(1, 5, 0, CURDATE() + INTERVAL 57 DAY, NULL, 'pending'),
(1, 6, 0, CURDATE() + INTERVAL 87 DAY, NULL, 'pending'),
(1, 7, 0, CURDATE() + INTERVAL 117 DAY, NULL, 'pending'),
(1, 8, 0, CURDATE() + INTERVAL 147 DAY, NULL, 'pending'),
(1, 9, 0, CURDATE() + INTERVAL 177 DAY, NULL, 'pending'),
(1, 10, 0, CURDATE() + INTERVAL 207 DAY, NULL, 'pending'),
(1, 11, 0, CURDATE() + INTERVAL 237 DAY, NULL, 'pending'),
(1, 12, 0, CURDATE() + INTERVAL 267 DAY, NULL, 'pending'),
(1, 13, 0, CURDATE() + INTERVAL 297 DAY, NULL, 'pending'),
(1, 14, 0, CURDATE() + INTERVAL 327 DAY, NULL, 'pending'),
(1, 15, 0, CURDATE() + INTERVAL 357 DAY, NULL, 'pending'),
(1, 16, 0, CURDATE() + INTERVAL 387 DAY, NULL, 'pending'),
(1, 17, 0, CURDATE() + INTERVAL 417 DAY, NULL, 'pending'),
(1, 18, 0, CURDATE() + INTERVAL 447 DAY, NULL, 'pending'),
(1, 19, 0, CURDATE() + INTERVAL 477 DAY, NULL, 'pending'),
(1, 20, 0, CURDATE() + INTERVAL 507 DAY, NULL, 'pending');

-- ------------------------------------------------------------
-- workers (staff)
-- ------------------------------------------------------------
CREATE TABLE workers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  serial_no VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  cnic VARCHAR(20),
  designation VARCHAR(60) NOT NULL,
  monthly_salary DECIMAL(12,2) NOT NULL,
  joining_date DATE NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO workers (serial_no, full_name, phone, cnic, designation, monthly_salary, joining_date, status) VALUES
('EMP-0001', 'Bilal Hussain', '0301-2223334', '42101-7654321-1', 'Salesman', 35000, CURDATE() - INTERVAL 200 DAY, 'active'),
('EMP-0002', 'Farhan Shaikh', '0345-5556667', '42101-1122334-1', 'Mechanic', 30000, CURDATE() - INTERVAL 120 DAY, 'active');

-- ------------------------------------------------------------
-- worker_attendance
-- ------------------------------------------------------------
CREATE TABLE worker_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  worker_id INT NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('present','absent','leave','half_day') NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_worker_date (worker_id, attendance_date),
  FOREIGN KEY (worker_id) REFERENCES workers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO worker_attendance (worker_id, attendance_date, status) VALUES
(1, CURDATE() - INTERVAL 1 DAY, 'present'),
(1, CURDATE() - INTERVAL 2 DAY, 'present'),
(1, CURDATE() - INTERVAL 3 DAY, 'leave'),
(2, CURDATE() - INTERVAL 1 DAY, 'present'),
(2, CURDATE() - INTERVAL 2 DAY, 'absent');

-- ------------------------------------------------------------
-- worker_salary_payments
-- ------------------------------------------------------------
CREATE TABLE worker_salary_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  worker_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  base_salary DECIMAL(12,2) NOT NULL,
  deductions DECIMAL(12,2) NOT NULL DEFAULT 0,
  bonus DECIMAL(12,2) NOT NULL DEFAULT 0,
  net_paid DECIMAL(12,2) NOT NULL,
  payment_date DATE NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_worker_month (worker_id, month, year),
  FOREIGN KEY (worker_id) REFERENCES workers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- expense_categories + expenses
-- ------------------------------------------------------------
CREATE TABLE expense_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO expense_categories (name) VALUES
('Rent'), ('Electricity'), ('Maintenance'), ('Salaries'), ('Misc');

CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  description VARCHAR(255),
  expense_date DATE NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES expense_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO expenses (category_id, amount, description, expense_date) VALUES
(1, 45000, 'Showroom rent — this month', CURDATE() - INTERVAL 5 DAY),
(2, 8500, 'Electricity bill', CURDATE() - INTERVAL 4 DAY),
(3, 3200, 'Showroom generator servicing', CURDATE() - INTERVAL 2 DAY);

SET FOREIGN_KEY_CHECKS = 1;
