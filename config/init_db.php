<?php
// Include database configuration
require_once 'database.php';

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating users table: " . $conn->error . "<br>";
}

// Create facilities table
$sql = "CREATE TABLE IF NOT EXISTS facilities (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('laboratory', 'hall', 'classroom', 'other') NOT NULL,
    capacity INT(11) NOT NULL,
    location VARCHAR(100) NOT NULL,
    description TEXT,
    image_path VARCHAR(255),
    status ENUM('available', 'maintenance') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating facilities table: " . $conn->error . "<br>";
}

// Create equipment table
$sql = "CREATE TABLE IF NOT EXISTS equipment (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('projector', 'audio', 'computer', 'other') NOT NULL,
    quantity INT(11) NOT NULL DEFAULT 1,
    description TEXT,
    image_path VARCHAR(255),
    status ENUM('available', 'maintenance') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating equipment table: " . $conn->error . "<br>";
}

// Create bookings table
$sql = "CREATE TABLE IF NOT EXISTS bookings (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    facility_id INT(11) NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating bookings table: " . $conn->error . "<br>";
}

// Create equipment_bookings table (for equipment attached to bookings)
$sql = "CREATE TABLE IF NOT EXISTS equipment_bookings (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT(11) NOT NULL,
    equipment_id INT(11) NOT NULL,
    quantity INT(11) NOT NULL DEFAULT 1,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating equipment_bookings table: " . $conn->error . "<br>";
}

// Create messages table for communication
$sql = "CREATE TABLE IF NOT EXISTS messages (
    id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sender_id INT(11) NOT NULL,
    receiver_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating messages table: " . $conn->error . "<br>";
}

// Insert default admin user
$admin_password = password_hash("admin123", PASSWORD_DEFAULT);
$sql = "INSERT INTO users (username, password, email, full_name, department, role) 
        VALUES ('admin', '$admin_password', 'admin@school.edu', 'System Administrator', 'IT Department', 'admin')
        ON DUPLICATE KEY UPDATE id=id";

if ($conn->query($sql) !== TRUE) {
    echo "Error creating default admin: " . $conn->error . "<br>";
} else {
    echo "Database initialized successfully!";
}

$conn->close();
?> 