<?php
include '../Logical_Database/database.php';

try {
    // Create rooms table
    $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        type VARCHAR(50) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        capacity INT NOT NULL,
        size VARCHAR(50),
        available BOOLEAN DEFAULT TRUE,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create bookings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        room_id INT NOT NULL,
        check_in DATE NOT NULL,
        check_out DATE NOT NULL,
        guests INT NOT NULL,
        status ENUM('confirmed', 'cancelled', 'completed') DEFAULT 'confirmed',
        total_amount DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
    )");

    // Insert sample rooms data
    $pdo->exec("INSERT IGNORE INTO rooms (name, type, description, price, capacity, size, image_url) VALUES
        ('Ocean View Suite', 'Suite', 'Luxurious suite with breathtaking ocean view, king-sized bed, and private balcony. Perfect for romantic getaways.', 299.99, 3, '650 sq ft', 'suite.jpg'),
        ('Executive Deluxe', 'Deluxe', 'Spacious room with modern amenities, work desk, and premium bathroom facilities. Ideal for business travelers.', 199.99, 2, '450 sq ft', 'deluxe.jpg'),
        ('Standard Comfort', 'Standard', 'Comfortable room with all essential amenities for a pleasant stay. Great value for budget-conscious travelers.', 129.99, 2, '350 sq ft', 'standard.jpg'),
        ('Presidential Suite', 'Suite', 'Ultra-luxurious suite with separate living area, jacuzzi, and premium services. The ultimate luxury experience.', 499.99, 4, '1000 sq ft', 'presidential.jpg'),
        ('Family Room', 'Family', 'Spacious room with two double beds, perfect for families. Includes child-friendly amenities and extra space.', 229.99, 4, '550 sq ft', 'family.jpg'),
        ('Business Class', 'Business', 'Designed for business travelers with enhanced workspace, high-speed internet, and meeting facilities.', 179.99, 2, '400 sq ft', 'business.jpg')
    ");

    echo "Database tables created successfully!<br>";
    echo "Sample rooms data inserted!<br>";
    echo "<a href='rooms.php'>Go to Rooms Page</a>";

} catch (PDOException $e) {
    die("Error creating tables: " . $e->getMessage());
}
?>