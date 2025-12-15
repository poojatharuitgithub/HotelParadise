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
            // Check if room is available
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE room_id = ? AND status = 'confirmed' AND (
                (check_in <= ? AND check_out >= ?) OR 
                (check_in <= ? AND check_out >= ?) OR
                (check_in >= ? AND check_out <= ?)
            )");
            $stmt->execute([$room_id, $check_in, $check_in, $check_out, $check_out, $check_in, $check_out]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Sorry, this room is not available for the selected dates';
            } else {
                // Get room price
                $room_stmt = $pdo->prepare("SELECT price FROM rooms WHERE id = ?");
                $room_stmt->execute([$room_id]);
                $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
                
                // Calculate total amount
                $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                $total_amount = $nights * $room['price'];
                
                // Create booking
                $stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
                if ($stmt->execute([$user_id, $room_id, $check_in, $check_out, $guests, $total_amount])) {
                    $success = 'Room booked successfully! Total amount: $' . number_format($total_amount, 2);
                } else {
                    $error = 'Booking failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch available rooms with error handling
try {
    $stmt = $pdo->query("SELECT * FROM rooms WHERE available = 1");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($rooms)) {
        $error = 'No rooms available at the moment. Please check back later.';
    }
} catch (PDOException $e) {
    $error = 'Error loading rooms: ' . $e->getMessage();
    $rooms = [];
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

.rooms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
    margin-top: 40px;
}

.room-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
}

.room-card:hover {
    transform: translateY(-5px);
}

.room-image {
    width: 100%;
    height: 200px;
    background: linear-gradient(45deg, #0077b6, #00b4d8);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
}

.room-content {
    padding: 25px;
}

.room-content h3 {
    color: #0077b6;
    margin-bottom: 10px;
    font-size: 1.5rem;
}

.room-price {
    font-size: 1.5rem;
    color: #ff6b6b;
    font-weight: bold;
    margin-bottom: 15px;
}

.room-features {
    list-style: none;
    padding: 0;
    margin-bottom: 20px;
}

.room-features li {
    padding: 5px 0;
    color: #555;
}

.room-features li i {
    color: #0077b6;
    margin-right: 10px;
    width: 20px;
}

.booking-form {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-top: 15px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.btn-book {
    width: 100%;
    padding: 12px;
    background: #ff6b6b;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1.1rem;
    cursor: pointer;
    transition: 0.3s;
}

.btn-book:hover {
    background: #ff5252;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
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

.room-type {
    display: inline-block;
    background: #0077b6;
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.no-rooms {
    text-align: center;
    padding: 50px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.no-rooms i {
    font-size: 4rem;
    color: #0077b6;
    margin-bottom: 20px;
}
</style>

<div class="rooms-container">
    <div class="welcome-message">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
        <p>Discover our luxurious rooms and suites for your perfect stay</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error && !empty($rooms)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (empty($rooms)): ?>
        <div class="no-rooms">
            <i class="fas fa-bed"></i>
            <h2>No Rooms Available</h2>
            <p>We're currently updating our room inventory. Please check back later or contact us for availability.</p>
            <p><a href="setup_database.php" style="color: #0077b6; text-decoration: underline;">Click here to setup sample rooms data</a></p>
        </div>
    <?php else: ?>
        <div class="rooms-grid">
            <?php foreach ($rooms as $room): ?>
            <div class="room-card">
                <div class="room-image">
                    <i class="fas fa-bed"></i>
                </div>
                <div class="room-content">
                    <span class="room-type"><?php echo htmlspecialchars($room['type']); ?></span>
                    <h3><?php echo htmlspecialchars($room['name']); ?></h3>
                    <div class="room-price">Rs<?php echo number_format($room['price'], 2); ?>/night</div>
                    
                    <ul class="room-features">
                        <li><i class="fas fa-user"></i> <?php echo $room['capacity']; ?> Guests</li>
                        <li><i class="fas fa-expand"></i> <?php echo $room['size']; ?> sq ft</li>
                        <li><i class="fas fa-wifi"></i> Free WiFi</li>
                        <li><i class="fas fa-tv"></i> Smart TV</li>
                        <li><i class="fas fa-snowflake"></i> Air Conditioning</li>
                    </ul>
                    
                    <p><?php echo htmlspecialchars($room['description']); ?></p>
                    
                    <div class="booking-form">
                        <form method="POST" action="">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            
                            <div class="form-group">
                                <label for="check_in_<?php echo $room['id']; ?>">Check-in Date</label>
                                <input type="date" id="check_in_<?php echo $room['id']; ?>" name="check_in" required 
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="check_out_<?php echo $room['id']; ?>">Check-out Date</label>
                                <input type="date" id="check_out_<?php echo $room['id']; ?>" name="check_out" required 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="guests_<?php echo $room['id']; ?>">Number of Guests</label>
                                <select id="guests_<?php echo $room['id']; ?>" name="guests" required>
                                    <?php for ($i = 1; $i <= $room['capacity']; $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <button type="submit" name="book_room" class="btn-book">Book Now</button>
                        </form>
                        
                    </div>
                </div>
            </div>
            
        
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>