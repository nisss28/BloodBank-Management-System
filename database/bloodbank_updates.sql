-- Blood Bank Locations Table
CREATE TABLE IF NOT EXISTS blood_banks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(50) NOT NULL,
    state VARCHAR(50) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    country VARCHAR(50) NOT NULL DEFAULT 'India',
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    working_hours TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Blood Bank Inventory (by blood bank)
CREATE TABLE IF NOT EXISTS blood_bank_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    blood_bank_id INT NOT NULL,
    blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    units_available INT NOT NULL DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (blood_bank_id) REFERENCES blood_banks(id) ON DELETE CASCADE,
    UNIQUE KEY (blood_bank_id, blood_group)
);

-- Donation Appointments
CREATE TABLE IF NOT EXISTS donation_appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    blood_bank_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id) ON DELETE CASCADE,
    FOREIGN KEY (blood_bank_id) REFERENCES blood_banks(id) ON DELETE CASCADE
);

-- Blood Request Fulfillment
CREATE TABLE IF NOT EXISTS request_fulfillment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    blood_bank_id INT NOT NULL,
    units_provided INT NOT NULL,
    fulfilled_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (blood_bank_id) REFERENCES blood_banks(id) ON DELETE CASCADE
);

-- Insert sample blood banks (replace with real data)
INSERT INTO blood_banks (name, address, city, state, postal_code, phone, email, latitude, longitude, working_hours) VALUES
('City Blood Bank', '123 Health Street', 'Mumbai', 'Maharashtra', '400001', '02223456789', 'info@citybloodbank.com', 19.0760, 72.8777, 'Mon-Sat: 9:00 AM - 8:00 PM'),
('LifeLine Blood Center', '456 Life Avenue', 'Delhi', 'Delhi', '110001', '01123456789', 'info@lifelineblood.org', 28.6139, 77.2090, '24/7'),
('Hope Blood Bank', '789 Hope Road', 'Bangalore', 'Karnataka', '560001', '08023456789', 'hope@bloodbank.in', 12.9716, 77.5946, 'Mon-Sun: 8:00 AM - 10:00 PM');

-- Insert sample blood bank inventory
INSERT INTO blood_bank_inventory (blood_bank_id, blood_group, units_available) VALUES
(1, 'A+', 15), (1, 'A-', 8), (1, 'B+', 12), (1, 'B-', 5),
(1, 'AB+', 4), (1, 'AB-', 2), (1, 'O+', 20), (1, 'O-', 10),
(2, 'A+', 25), (2, 'A-', 10), (2, 'B+', 18), (2, 'B-', 7),
(2, 'AB+', 6), (2, 'AB-', 3), (2, 'O+', 30), (2, 'O-', 15),
(3, 'A+', 10), (3, 'A-', 5), (3, 'B+', 8), (3, 'B-', 3),
(3, 'AB+', 2), (3, 'AB-', 1), (3, 'O+', 15), (3, 'O-', 8);
