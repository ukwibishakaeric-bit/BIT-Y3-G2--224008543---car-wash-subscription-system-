USE carwash_subscription_db;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Users (Company Admin & Customers)
-- Password for all sample accounts: Password123!
INSERT INTO users (username, email, password_hash, role) VALUES
('admin_sparkle', 'admin@sparkleride.rw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('eric_ukwibishaka', 'eric.ukwibishaka@stud.ur.ac.rw', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
('aline_keza', 'aline.keza@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
('patrick_mugisha', 'patrick.mugisha@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- 2. Company Monthly Car Wash Plans
INSERT INTO plans (name, price, washes_per_month) VALUES
('Basic Monthly', 15000.00, 4),
('Standard Monthly', 28000.00, 8),
('Premium Unlimited Care', 45000.00, 16),
('Executive SUV Care', 60000.00, 20);

-- 3. Vehicles (each with a car photo path)
INSERT INTO vehicles (user_id, plate_no, model, image_path) VALUES
(2, 'RAE412B', 'Toyota Corolla', 'images/car-sedan.jpg'),
(2, 'RAF809C', 'Hyundai Tucson', 'images/car-suv.jpg'),
(3, 'RAD215A', 'Honda Civic', 'images/car-hatchback.jpg'),
(4, 'RAG550D', 'Toyota Land Cruiser Prado', 'images/car-prado.jpg'),
(3, 'RAH102E', 'Kia Sportage', 'images/car-suv.jpg');

-- 4. Subscriptions (covers pending, confirmed, rejected, cancelled, and expired with remaining_washes)
INSERT INTO subscriptions (
    user_id,
    vehicle_id,
    plan_id,
    customer_email,
    customer_phone,
    customer_address,
    subscribed_price,
    remaining_washes,
    discount_reason,
    admin_note,
    start_date,
    end_date,
    status
) VALUES
-- Confirmed active subscription with 6 of 8 washes remaining
(
    2,
    1,
    2,
    'eric.ukwibishaka@stud.ur.ac.rw',
    '+250788123456',
    'Huye, Ngoma Sector',
    28000.00,
    6,
    NULL,
    'Confirmed by SparkleRide Admin',
    '2026-12-01',
    '2026-12-31',
    'confirmed'
),
-- Pending subscription awaiting Admin confirmation
(
    2,
    2,
    4,
    'eric.ukwibishaka@stud.ur.ac.rw',
    '+250788123456',
    'Huye, Ngoma Sector',
    55000.00,
    20,
    'Customer loyal multi-car request',
    'Awaiting final verification',
    '2026-12-03',
    '2027-01-02',
    'pending'
),
-- Rejected subscription with Admin note
(
    3,
    3,
    1,
    'aline.keza@example.com',
    '+250788654321',
    'Kigali, Gasabo - Kimironko',
    15000.00,
    4,
    NULL,
    'Plate photo unclear; please upload a clear photo',
    '2026-12-01',
    '2026-12-31',
    'rejected'
),
-- Expired subscription because all washes were used (0 remaining)
(
    4,
    4,
    3,
    'patrick.mugisha@example.com',
    '+250788998877',
    'Kigali, Kicukiro - Niboye',
    45000.00,
    0,
    NULL,
    'All 16 washes completed',
    '2026-11-01',
    '2026-11-30',
    'expired'
),
-- Cancelled subscription by customer
(
    3,
    5,
    2,
    'aline.keza@example.com',
    '+250788654321',
    'Kigali, Gasabo - Kimironko',
    28000.00,
    5,
    NULL,
    'Cancelled by customer',
    '2026-11-15',
    '2026-12-15',
    'cancelled'
);