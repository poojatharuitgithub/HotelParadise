<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = "Rooms";
include 'header.php';
include '../Logical_Database/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// Handle room booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_room'])) {
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $guests = $_POST['guests'];
    $user_id = $_SESSION['user_id'];

    // Validate dates
    if (strtotime($check_in) >= strtotime($check_out)) {
        $error = 'Check-out date must be after check-in date';
    } else {
        try {
            // Check if room is available for the selected dates
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE room_id = ? AND status = 'confirmed' AND (
                (check_in <= ? AND check_out >= ?) OR 
                (check_in <= ? AND check_out >= ?) OR
                (check_in >= ? AND check_out <= ?)
            )");
            $stmt->execute([$room_id, $check_in, $check_in, $check_out, $check_out, $check_in, $check_out]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Sorry, this room is not available for the selected dates';
            } else {
                // Get room details
                $room_stmt = $pdo->prepare("SELECT price, type, name FROM rooms WHERE id = ?");
                $room_stmt->execute([$room_id]);
                $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
                
                // Calculate total amount
                $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                $total_amount = $nights * $room['price'];
                
                // Create booking
                $stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
                if ($stmt->execute([$user_id, $room_id, $check_in, $check_out, $guests, $total_amount])) {
                    $success = 'Room ' . htmlspecialchars($room['name']) . ' ('.htmlspecialchars($room['type']).') booked successfully! Total amount: Rs' . number_format($total_amount, 2);
                } else {
                    $error = 'Booking failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch room types and their availability status
try {
    // Get distinct room types with their first room as representative
    $room_types = [];
    $types_stmt = $pdo->query("SELECT DISTINCT type FROM rooms WHERE available = 1 ORDER BY 
        CASE type 
            WHEN 'presidential' THEN 1
            WHEN 'suite' THEN 2
            WHEN 'deluxe' THEN 3
            WHEN 'family' THEN 4
            WHEN 'standard' THEN 5
            ELSE 6
        END");
    
    while ($type_row = $types_stmt->fetch(PDO::FETCH_ASSOC)) {
        $type = $type_row['type'];
        
        // Get all rooms of this type (we'll check their availability)
        $rooms_stmt = $pdo->prepare("SELECT * FROM rooms WHERE type = ? AND available = 1 ORDER BY id");
        $rooms_stmt->execute([$type]);
        $rooms = $rooms_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For each room, check if it has active bookings
        $available_rooms = [];
        $booked_rooms = [];
        
        foreach ($rooms as $room) {
            // Check for active bookings (check_out >= today)
            $booking_stmt = $pdo->prepare("SELECT COUNT(*) as active_bookings FROM bookings 
                WHERE room_id = ? AND status = 'confirmed' AND check_out >= CURDATE()");
            $booking_stmt->execute([$room['id']]);
            $booking_count = $booking_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($booking_count['active_bookings'] > 0) {
                $room['status'] = 'booked';
                $booked_rooms[] = $room;
            } else {
                $room['status'] = 'available';
                $available_rooms[] = $room;
            }
        }
        
        // If we have at least one available room, show the room type
        if (!empty($available_rooms) || !empty($booked_rooms)) {
            $room_types[$type] = [
                'representative_room' => !empty($rooms) ? $rooms[0] : null, // First room as representative
                'available_count' => count($available_rooms),
                'total_count' => count($rooms),
                'available_rooms' => $available_rooms,
                'booked_rooms' => $booked_rooms
            ];
        }
    }
    
    if (empty($room_types)) {
        $error = 'No rooms available at the moment. Please check back later.';
    }
    
} catch (PDOException $e) {
    $error = 'Error loading rooms: ' . $e->getMessage();
    $room_types = [];
}
?>

<style>
.rooms-container {
    max-width: 1200px;
    margin: 100px auto 50px;
    padding: 20px;
}

.welcome-message {
    text-align: center;
    margin-bottom: 40px;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.welcome-message h1 {
    margin-bottom: 10px;
    font-size: 2.5rem;
}

.welcome-message p {
    font-size: 1.2rem;
    opacity: 0.9;
}

.room-type-section {
    margin-bottom: 40px;
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.room-type-header {
    background: linear-gradient(135deg, #2d4059, #4a6491);
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.room-type-header h2 {
    margin: 0;
    font-size: 1.8rem;
}

.room-count {
    background: rgba(255,255,255,0.2);
    padding: 8px 20px;
    border-radius: 20px;
    font-size: 1rem;
    font-weight: bold;
}

.room-display {
    padding: 30px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    align-items: center;
}

@media (max-width: 768px) {
    .room-display {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}

.room-image-container {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.room-image {
    width: 100%;
    height: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 4rem;
}

.standard-room { background: linear-gradient(45deg, #0077b6, #00b4d8); }
.deluxe-room { background: linear-gradient(45deg, #4361ee, #3a0ca3); }
.suite-room { background: linear-gradient(45deg, #f72585, #b5179e); }
.presidential-room { background: linear-gradient(45deg, #4cc9f0, #4361ee); }
.family-room { background: linear-gradient(45deg, #ff9e00, #ff5400); }

.room-info {
    padding: 20px;
}

.room-name {
    color: #2d4059;
    margin-bottom: 10px;
    font-size: 2rem;
}

.room-price {
    font-size: 2rem;
    color: #ff6b6b;
    font-weight: bold;
    margin-bottom: 20px;
}

.room-description {
    color: #555;
    margin-bottom: 25px;
    line-height: 1.6;
    font-size: 1.1rem;
}

.room-features {
    list-style: none;
    padding: 0;
    margin-bottom: 30px;
}

.room-features li {
    padding: 8px 0;
    color: #555;
    border-bottom: 1px solid #eee;
    display: flex;
    align-items: center;
}

.room-features li:last-child {
    border-bottom: none;
}

.room-features li i {
    color: #0077b6;
    margin-right: 15px;
    width: 20px;
    font-size: 1.2rem;
}

.booking-section {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    margin-top: 20px;
}

.availability-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 10px 15px;
    border-radius: 8px;
    font-weight: bold;
}

.available-info {
    background: #e8f5e8;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}

.booked-info {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.booking-form {
    margin-top: 20px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 20px;
}

@media (max-width: 480px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
    font-size: 0.95rem;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus, .form-group select:focus {
    outline: none;
    border-color: #0077b6;
    box-shadow: 0 0 0 2px rgba(0,119,182,0.1);
}

.btn-book {
    width: 100%;
    padding: 15px;
    background: #ff6b6b;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.2rem;
    cursor: pointer;
    transition: 0.3s;
    font-weight: bold;
    letter-spacing: 1px;
}

.btn-book:hover:not(:disabled) {
    background: #ff5252;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255,107,107,0.3);
}

.btn-book:disabled {
    background: #cccccc;
    cursor: not-allowed;
    transform: none;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    text-align: center;
    font-size: 1.1rem;
}

.alert-success {
    background: #e8f5e8;
    color: #2e7d32;
    border: 1px solid #c8e6c9;
}

.alert-error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.no-rooms-section {
    text-align: center;
    padding: 60px 40px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin: 30px 0;
}

.no-rooms-section i {
    font-size: 5rem;
    color: #0077b6;
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-rooms-section h3 {
    color: #2d4059;
    margin-bottom: 15px;
}

.booked-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.booked-room-card {
    opacity: 0.8;
}

.room-numbers {
    margin-top: 10px;
    font-size: 0.9rem;
    color: #666;
}

.room-numbers span {
    padding: 2px 8px;
    border-radius: 3px;
    margin-right: 5px;
    font-size: 0.85rem;
}

.available-room {
    background: #e8f5e8;
    color: #2e7d32;
}

.booked-room {
    background: #ffebee;
    color: #c62828;
}
</style>

<div class="rooms-container">
    <div class="welcome-message">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
        <p>Choose from our luxurious room types. All rooms of the same type are identical.</p>
        <?php if (isset($_SESSION['user_id'])): ?>
    <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a></li>
<?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error && !empty($room_types)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (empty($room_types)): ?>
        <div class="no-rooms-section">
            <i class="fas fa-bed"></i>
            <h3>No Rooms Available</h3>
            <p>All our rooms are currently booked. Please check back later.</p>
            <p><a href="setup_database.php" style="color: #0077b6; text-decoration: underline;">Click here to setup sample rooms data</a></p>
        </div>
    <?php else: ?>
        <?php foreach ($room_types as $type => $type_data): 
            $room = $type_data['representative_room'];
            if (!$room) continue;
            
            // Check if ANY room of this type is available
            $has_available_rooms = ($type_data['available_count'] > 0);
            $is_room_booked = (!$has_available_rooms); // If no rooms available, mark as booked
        ?>
            <div class="room-type-section">
                <div class="room-type-header">
                    <h2><?php echo htmlspecialchars(ucfirst($type)); ?> Room</h2>
                    <div class="room-count <?php echo $has_available_rooms ? 'available-info' : 'booked-info'; ?>">
                        <?php if ($has_available_rooms): ?>
                            <i class="fas fa-check-circle"></i> 
                            <?php echo $type_data['available_count']; ?> Available
                        <?php else: ?>
                            <i class="fas fa-times-circle"></i> All Booked
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="room-display <?php echo !$has_available_rooms ? 'booked-room-card' : ''; ?>">
                    <div class="room-image-container">
                        <div class="room-image <?php echo strtolower($type) . '-room'; ?>">
                            <?php if ($has_available_rooms): ?>
                                <i class="fas fa-bed"></i>
                            <?php else: ?>
                                <div class="booked-overlay">
                                    <span>Booked</span>
                                </div>
                                <i class="fas fa-bed" style="opacity: 0.3;"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="room-info">
                        <h3 class="room-name"><?php echo htmlspecialchars(ucfirst($type)); ?> Room</h3>
                        <div class="room-price">Rs<?php echo number_format($room['price'], 2); ?>/night</div>
                        
                        <p class="room-description"><?php echo htmlspecialchars($room['description']); ?></p>
                        
                        <ul class="room-features">
                            <li><i class="fas fa-user"></i> <strong>Capacity:</strong> <?php echo $room['capacity']; ?> Guests</li>
                            <li><i class="fas fa-expand"></i> <strong>Size:</strong> <?php echo $room['size']; ?> sq ft</li>
                            <li><i class="fas fa-wifi"></i> Free High-Speed WiFi</li>
                            <li><i class="fas fa-tv"></i> 55" Smart TV with Streaming</li>
                            <li><i class="fas fa-snowflake"></i> Central Air Conditioning</li>
                            <li><i class="fas fa-concierge-bell"></i> 24/7 Room Service</li>
                            <li><i class="fas fa-shower"></i> Luxury Bathroom Amenities</li>
                        </ul>
                        
                        <div class="room-numbers">
                            <strong>Room Status:</strong>
                            <?php foreach ($type_data['available_rooms'] as $available_room): ?>
                                <span class="available-room">
                                    Room #<?php echo str_pad($available_room['id'], 3, '0', STR_PAD_LEFT); ?>
                                </span>
                            <?php endforeach; ?>
                            
                            <?php foreach ($type_data['booked_rooms'] as $booked_room): ?>
                                <span class="booked-room">
                                    Room #<?php echo str_pad($booked_room['id'], 3, '0', STR_PAD_LEFT); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="booking-section">
                            <div class="availability-info <?php echo $has_available_rooms ? 'available-info' : 'booked-info'; ?>">
                                <span>
                                    <?php if ($has_available_rooms): ?>
                                        <i class="fas fa-check-circle"></i> 
                                        <?php echo $type_data['available_count']; ?> of <?php echo $type_data['total_count']; ?> rooms available
                                    <?php else: ?>
                                        <i class="fas fa-times-circle"></i> 
                                        All <?php echo $type_data['total_count']; ?> rooms are booked
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <?php if ($has_available_rooms): ?>
                                <div class="booking-form">
                                    <form method="POST" action="">
                                        <!-- Select first available room -->
                                        <input type="hidden" name="room_id" value="<?php echo $type_data['available_rooms'][0]['id']; ?>">
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="check_in_<?php echo $type; ?>">
                                                    <i class="fas fa-calendar-check"></i> Check-in Date
                                                </label>
                                                <input type="date" id="check_in_<?php echo $type; ?>" 
                                                       name="check_in" required 
                                                       min="<?php echo date('Y-m-d'); ?>"
                                                       value="<?php echo date('Y-m-d'); ?>">
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="check_out_<?php echo $type; ?>">
                                                    <i class="fas fa-calendar-times"></i> Check-out Date
                                                </label>
                                                <input type="date" id="check_out_<?php echo $type; ?>" 
                                                       name="check_out" required 
                                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                                       value="<?php echo date('Y-m-d', strtotime('+2 days')); ?>">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="guests_<?php echo $type; ?>">
                                                <i class="fas fa-users"></i> Number of Guests
                                            </label>
                                            <select id="guests_<?php echo $type; ?>" name="guests" required>
                                                <?php for ($i = 1; $i <= $room['capacity']; $i++): ?>
                                                    <option value="<?php echo $i; ?>" <?php echo $i == 1 ? 'selected' : ''; ?>>
                                                        <?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?>
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        
                                        <button type="submit" name="book_room" class="btn-book">
                                            <i class="fas fa-bookmark"></i> Book <?php echo ucfirst($type); ?> Room
                                        </button>
                                        
                                        <p style="margin-top: 15px; font-size: 0.9rem; color: #666; text-align: center;">
                                            <i class="fas fa-info-circle"></i> All <?php echo ucfirst($type); ?> rooms are identical. We'll assign you an available room.
                                        </p>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div style="text-align: center; padding: 20px;">
                                    <i class="fas fa-calendar-times" style="font-size: 3rem; color: #ff6b6b; margin-bottom: 15px;"></i>
                                    <h3 style="color: #c62828; margin-bottom: 10px;">Fully Booked</h3>
                                    <p style="color: #666; margin-bottom: 20px;">
                                        All <?php echo $type_data['total_count']; ?> <?php echo $type; ?> rooms are currently occupied.
                                    </p>
                                    <button class="btn-book" disabled>
                                        <i class="fas fa-ban"></i> No Rooms Available
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
// Update minimum check-out date when check-in changes
document.addEventListener('DOMContentLoaded', function() {
    const checkInInputs = document.querySelectorAll('input[name="check_in"]');
    const checkOutInputs = document.querySelectorAll('input[name="check_out"]');
    
    checkInInputs.forEach((checkIn, index) => {
        checkIn.addEventListener('change', function() {
            const checkOut = checkOutInputs[index];
            const nextDay = new Date(this.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            
            // If current check-out is before new min, update it
            if (new Date(checkOut.value) < nextDay) {
                checkOut.value = nextDay.toISOString().split('T')[0];
            }
        });
    });
});
</script>

<?php include 'footer.php'; ?>