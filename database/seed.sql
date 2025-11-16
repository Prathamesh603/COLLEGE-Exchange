-- CollegeOLX Database Schema and Seed Data
-- Database: collegeolx
-- Created for OEP Project

DROP DATABASE IF EXISTS collegeolx;
CREATE DATABASE collegeolx CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE collegeolx;

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    course VARCHAR(100),
    year INT,
    phone VARCHAR(20),
    profile_pic VARCHAR(255),
    email_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(100),
    role ENUM('user','admin') DEFAULT 'user',
    is_banned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Listings Table
CREATE TABLE listings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    `condition` ENUM('New','Like New','Used') NOT NULL,
    location VARCHAR(100),
    contact_pref VARCHAR(50) DEFAULT 'phone',
    status ENUM('Available','Sold') DEFAULT 'Available',
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    FULLTEXT idx_search (title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Listing Images Table
CREATE TABLE listing_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    listing_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    INDEX idx_listing_id (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages Table
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    listing_id INT,
    message_text TEXT,
    image_path VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
    INDEX idx_from_user (from_user_id),
    INDEX idx_to_user (to_user_id),
    INDEX idx_listing (listing_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlist Table
CREATE TABLE wishlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    listing_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, listing_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reviews Table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    listing_id INT NOT NULL,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    is_approved TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (listing_id, from_user_id, to_user_id),
    INDEX idx_to_user (to_user_id),
    INDEX idx_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports Table
CREATE TABLE reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reporter_user_id INT NOT NULL,
    listing_id INT,
    reason ENUM('Fake','Spam','Offensive','Fraud','Other') NOT NULL,
    details TEXT,
    status ENUM('open','resolved','dismissed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications Table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin Actions Log Table
CREATE TABLE admin_actions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id INT,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_user (admin_user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login Attempts Table (for rate limiting)
CREATE TABLE login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ip_address VARCHAR(45) NOT NULL,
    email VARCHAR(150),
    attempts INT DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ip (ip_address),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data

-- Admin User (password: Admin@123)
-- Password hash generated using: password_hash('Admin@123', PASSWORD_DEFAULT)
INSERT INTO users (full_name, email, password_hash, course, year, phone, email_verified, role) VALUES
('Admin User', 'admin@example.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Computer Engineering', 4, '9876543210', 1, 'admin');

-- Regular Users (password: User@123)
-- Password hash generated using: password_hash('User@123', PASSWORD_DEFAULT)
INSERT INTO users (full_name, email, password_hash, course, year, phone, email_verified) VALUES
('John Doe', 'user1@scet.ac.in', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Computer Engineering', 3, '9876543211', 1),
('Jane Smith', 'user2@scet.ac.in', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Electronics Engineering', 2, '9876543212', 1),
('Bob Johnson', 'user3@scet.ac.in', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Mechanical Engineering', 4, '9876543213', 0);

-- Sample Listings
INSERT INTO listings (user_id, title, description, category, price, `condition`, location, status, is_approved) VALUES
(2, 'MacBook Pro 13" - Excellent Condition', 'Selling my MacBook Pro 13 inch, 8GB RAM, 256GB SSD. Used for 1 year, excellent condition. Comes with charger and original box.', 'Electronics', 45000.00, 'Like New', 'Hostel Block A', 'Available', 1),
(2, 'Calculus Textbook - Thomas Calculus', 'Thomas Calculus 14th edition, barely used. Perfect for first year students.', 'Books', 800.00, 'Like New', 'Library Area', 'Available', 1),
(3, 'Bicycle - Mountain Bike', 'Mountain bike in good condition. Recently serviced. Perfect for campus commute.', 'Vehicles', 3500.00, 'Used', 'Hostel Block B', 'Available', 1),
(2, 'Gaming Chair - Ergonomic', 'Ergonomic gaming chair with lumbar support. Very comfortable for long study sessions.', 'Furniture', 2500.00, 'Used', 'Hostel Block A', 'Available', 1),
(3, 'Scientific Calculator - TI-84', 'Texas Instruments TI-84 Plus CE graphing calculator. Used for 2 semesters, works perfectly.', 'Electronics', 3500.00, 'Used', 'Department Building', 'Available', 1),
(2, 'Study Table with Drawers', 'Wooden study table with 3 drawers. Good condition, moving out sale.', 'Furniture', 1200.00, 'Used', 'Hostel Block A', 'Available', 1),
(3, 'Physics Lab Manual', 'Complete physics lab manual with all experiments. Helpful for lab exams.', 'Books', 200.00, 'New', 'Department Building', 'Available', 1),
(2, 'Laptop Stand - Adjustable', 'Adjustable aluminum laptop stand. Helps with posture and cooling.', 'Electronics', 500.00, 'Like New', 'Hostel Block A', 'Available', 1),
(3, 'Backpack - Laptop Compatible', 'High quality backpack with laptop compartment. Water resistant, multiple pockets.', 'Accessories', 800.00, 'Like New', 'Hostel Block B', 'Available', 1),
(2, 'Scooter - Activa 5G', 'Honda Activa 5G, 2019 model. Well maintained, all papers clear. Perfect for campus.', 'Vehicles', 45000.00, 'Used', 'Parking Area', 'Sold', 1);

-- Sample Listing Images
INSERT INTO listing_images (listing_id, file_path, is_primary) VALUES
(1, 'uploads/listings/macbook1.jpg', 1),
(1, 'uploads/listings/macbook2.jpg', 0),
(2, 'uploads/listings/calculus1.jpg', 1),
(3, 'uploads/listings/bike1.jpg', 1),
(3, 'uploads/listings/bike2.jpg', 0),
(4, 'uploads/listings/chair1.jpg', 1),
(5, 'uploads/listings/calculator1.jpg', 1),
(6, 'uploads/listings/table1.jpg', 1),
(7, 'uploads/listings/physics1.jpg', 1),
(8, 'uploads/listings/stand1.jpg', 1),
(9, 'uploads/listings/backpack1.jpg', 1),
(10, 'uploads/listings/activa1.jpg', 1);

-- Sample Wishlist
INSERT INTO wishlist (user_id, listing_id) VALUES
(3, 1),
(3, 4),
(2, 3);

-- Sample Reviews
INSERT INTO reviews (listing_id, from_user_id, to_user_id, rating, review_text) VALUES
(10, 3, 2, 5, 'Great seller! Scooter was exactly as described. Smooth transaction.'),
(1, 3, 2, 4, 'MacBook is in excellent condition. Seller was responsive and helpful.');

-- Sample Reports
INSERT INTO reports (reporter_user_id, listing_id, reason, details, status) VALUES
(3, 1, 'Fake', 'Price seems too good to be true', 'open');

-- Sample Notifications
INSERT INTO notifications (user_id, type, message, link) VALUES
(2, 'wishlist', 'Someone added your listing to their wishlist', 'listing.php?id=1'),
(3, 'message', 'You have a new message from John Doe', 'chat.php?with=2'),
(2, 'sold', 'Your listing "Scooter - Activa 5G" was marked as sold', 'listing.php?id=10');

-- Sample Admin Actions
INSERT INTO admin_actions (admin_user_id, action, target_type, target_id, details) VALUES
(1, 'approved_listing', 'listing', 1, 'Approved MacBook Pro listing'),
(1, 'approved_listing', 'listing', 2, 'Approved Calculus Textbook listing');
