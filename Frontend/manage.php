<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Available Rooms";
include 'header.php';
include '../Logical_Database/database.php';

$success = '';
$error = '';

// Initialize search parameters
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$guests = $_GET['guests'] ?? 1;
$room_type = $_GET['room_type'] ?? '';

// Handle room booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_room'])) {
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $guests = $_POST['guests'];
    $user_id = $_SESSION['user_id'];
    $special_requests = $_POST['special_requests'] ?? '';

    // Validate dates
    if (strtotime($check_in) >= strtotime($check_out)) {
        $error = 'Check-out date must be after check-in date';
    } else {
        try {
            // Check if room is still available (double-check)
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE room_id = ? AND status IN ('pending', 'confirmed') AND (
                (check_in <= ? AND check_out >= ?) OR 
                (check_in <= ? AND check_out >= ?) OR
                (check_in >= ? AND check_out <= ?)
            )");
            $stmt->execute([$room_id, $check_in, $check_in, $check_out, $check_out, $check_in, $check_out]);
            
            if ($stmt->rowCount() > 0) {
                $error = 'Sorry, this room was just booked by someone else. Please choose another room.';
            } else {
                // Get room price
                $room_stmt = $pdo->prepare("SELECT price, name FROM rooms WHERE id = ?");
                $room_stmt->execute([$room_id]);
                $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($room) {
                    // Calculate total amount
                    $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                    $total_amount = $nights * $room['price'];
                    
                    // Create booking
                    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_amount, special_requests, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed')");
                    
                    if ($stmt->execute([$user_id, $room_id, $check_in, $check_out, $guests, $total_amount, $special_requests])) {
                        $booking_id = $pdo->lastInsertId();
                        $success = "Room '{$room['name']}' booked successfully! Booking ID: #{$booking_id}, Total Amount: Rs" . number_format($total_amount, 2);
                        
                        // Clear search parameters to show updated availability
                        $check_in = $check_out = '';
                        $guests = 1;
                        $room_type = '';
                        
                        // Redirect to avoid form resubmission
                        header("Location: available_rooms.php?success=" . urlencode($success));
                        exit();
                    } else {
                        $error = 'Booking failed. Please try again.';
                    }
                } else {
                    $error = 'Room not found. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get success message from URL if redirected
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Fetch available rooms based on search criteria
try {
    // Base query for available rooms
    $query = "SELECT DISTINCT r.* FROM rooms r WHERE r.available = 1";
    $params = [];

    // Add room type filter
    if (!empty($room_type)) {
        $query .= " AND r.type = ?";
        $params[] = $room_type;
    }

    // Add date availability filter if dates are provided
    if (!empty($check_in) && !empty($check_out)) {
        $query .= " AND r.id NOT IN (
            SELECT room_id FROM bookings 
            WHERE status IN ('pending', 'confirmed')
            AND (
                (check_in <= ? AND check_out >= ?) OR
                (check_in <= ? AND check_out >= ?) OR
                (check_in >= ? AND check_out <= ?)
            )
        )";
        $params = array_merge($params, [$check_out, $check_in, $check_in, $check_out, $check_in, $check_out]);
    }

    // Add capacity filter
    $query .= " AND r.capacity >= ?";
    $params[] = $guests;

    $query .= " ORDER BY r.price ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($rooms)) {
        $no_rooms_message = 'No rooms available matching your search criteria.';
        if (!empty($check_in) || !empty($check_out) || !empty($room_type) || $guests > 1) {
            $no_rooms_message .= ' Try adjusting your search filters.';
        }
    }
} catch (PDOException $e) {
    $error = 'Error loading rooms: ' . $e->getMessage();
    $rooms = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Hotel Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .rooms-container {
            max-width: 1200px;
            margin: 100px auto 50px;
            padding: 20px;
        }

        .welcome-message {
            text-align: center;
            margin-bottom: 30px;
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

        .search-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .btn-primary {
            background: #0077b6;
            color: white;
        }

        .btn-primary:hover {
            background: #005a8c;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }

        .room-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            position: relative;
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

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .btn-book {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-book:hover {
            background: #218838;
        }

        .btn-book:disabled {
            background: #6c757d;
            cursor: not-allowed;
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
            grid-column: 1 / -1;
        }

        .no-rooms i {
            font-size: 4rem;
            color: #0077b6;
            margin-bottom: 20px;
        }

        .availability-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #28a745;
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
        }

        .search-info {
            text-align: center;
            margin-bottom: 20px;
            color: #0077b6;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .room-type-filter {
            grid-column: 1 / -1;
        }

        .room-type-filter select {
            background: white;
        }

        .price-summary {
            background: #e8f5e8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: bold;
            color: #2e7d32;
        }

        .booking-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }

        .close:hover {
            color: #000;
        }

        .booking-summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .booking-detail {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .booking-total {
            font-weight: bold;
            font-size: 1.2rem;
            color: #0077b6;
            border-top: 1px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
            }
            
            .rooms-grid {
                grid-template-columns: 1fr;
            }
            
            .rooms-container {
                margin-top: 80px;
                padding: 10px;
            }
        }

        .real-time-update {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
            color: #1976d2;
        }

        .auto-refresh-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
            color: #856404;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="rooms-container">
        <div class="welcome-message">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
            <p>Discover and book from our available rooms - Real-time updates</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Real-time Update Info -->
        <div class="real-time-update">
            <i class="fas fa-sync-alt"></i> 
            <strong>Real-time Availability:</strong> Room availability updates automatically after each booking
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <form method="GET" action="" class="search-form" id="searchForm">
                <div class="form-group">
                    <label for="check_in">Check-in Date</label>
                    <input type="date" id="check_in" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="check_out">Check-out Date</label>
                    <input type="date" id="check_out" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="guests">Number of Guests</label>
                    <select id="guests" name="guests">
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $guests == $i ? 'selected' : ''; ?>><?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group room-type-filter">
                    <label for="room_type">Room Type</label>
                    <select id="room_type" name="room_type">
                        <option value="">All Types</option>
                        <option value="Single" <?php echo $room_type == 'Single' ? 'selected' : ''; ?>>Single</option>
                        <option value="Double" <?php echo $room_type == 'Double' ? 'selected' : ''; ?>>Double</option>
                        <option value="Suite" <?php echo $room_type == 'Suite' ? 'selected' : ''; ?>>Suite</option>
                        <option value="Deluxe" <?php echo $room_type == 'Deluxe' ? 'selected' : ''; ?>>Deluxe</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        🔍 Search Available Rooms
                    </button>
                    <?php if (!empty($check_in) || !empty($room_type) || $guests > 1): ?>
                        <a href="?" class="btn" style="background: #6c757d; color: white; margin-top: 10px; display: block;">
                            Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Available Rooms Section -->
        <?php if (!empty($rooms)): ?>
            <div class="search-info">
                <?php echo count($rooms); ?> Room<?php echo count($rooms) > 1 ? 's' : ''; ?> Available
                <?php if (!empty($check_in) && !empty($check_out)): ?>
                    for <?php echo date('M j', strtotime($check_in)); ?> - <?php echo date('M j, Y', strtotime($check_out)); ?>
                <?php endif; ?>
                <?php if (!empty($room_type)): ?>
                    • Type: <?php echo htmlspecialchars($room_type); ?>
                <?php endif; ?>
                <?php if ($guests > 1): ?>
                    • <?php echo $guests; ?> Guests
                <?php endif; ?>
            </div>

            <div class="auto-refresh-info">
                <i class="fas fa-info-circle"></i>
                Page automatically updates to show current availability after each booking
            </div>

            <div class="rooms-grid" id="roomsGrid">
                <?php foreach ($rooms as $room): 
                    // Calculate total price if dates are provided
                    $total_price = 0;
                    $nights = 0;
                    if (!empty($check_in) && !empty($check_out)) {
                        $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
                        $total_price = $room['price'] * $nights;
                    }
                ?>
                    <div class="room-card" id="room-<?php echo $room['id']; ?>">
                        <div class="availability-badge">✅ Available</div>
                        <div class="room-image">
                            <?php 
                            // Simple icon based on room type
                            $icons = [
                                'Single' => '👤',
                                'Double' => '👥',
                                'Suite' => '🏠',
                                'Deluxe' => '⭐'
                            ];
                            echo $icons[$room['type']] ?? '🏨';
                            ?>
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
                            
                            <?php if (!empty($check_in) && !empty($check_out) && $nights > 0): ?>
                                <div class="price-summary">
                                    Total for <?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?>: 
                                    <span style="color: #28a745;">Rs<?php echo number_format($total_price, 2); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="booking-form">
                                <button class="btn-book" onclick="openBookingModal(<?php echo $room['id']; ?>, '<?php echo addslashes($room['name']); ?>', <?php echo $room['price']; ?>, '<?php echo addslashes($room['type']); ?>')"
                                        <?php echo (empty($check_in) || empty($check_out)) ? 'disabled' : ''; ?>>
                                    📅 Book Now
                                </button>
                                
                                <?php if (empty($check_in) || empty($check_out)): ?>
                                    <p style="color: #dc3545; font-size: 0.8rem; text-align: center; margin-top: 5px;">
                                        Please select check-in and check-out dates above
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-rooms">
                <i class="fas fa-bed"></i>
                <h2>No Available Rooms Found</h2>
                <p><?php echo $no_rooms_message ?? 'Please try different search criteria or check back later.'; ?></p>
                <?php if (!empty($check_in) || !empty($room_type) || $guests > 1): ?>
                    <a href="?" class="btn btn-primary" style="margin-top: 15px;">
                        View All Available Rooms
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="booking-modal">
        <div class="modal-content">
            <span class="close" onclick="closeBookingModal()">&times;</span>
            <h2>Complete Your Booking</h2>
            
            <div class="booking-summary">
                <h3 id="modalRoomName" style="margin-top: 0; color: #0077b6;"></h3>
                <div class="booking-detail">
                    <span>Room Type:</span>
                    <span id="modalRoomType"></span>
                </div>
                <div class="booking-detail">
                    <span>Check-in:</span>
                    <span id="modalCheckIn"></span>
                </div>
                <div class="booking-detail">
                    <span>Check-out:</span>
                    <span id="modalCheckOut"></span>
                </div>
                <div class="booking-detail">
                    <span>Guests:</span>
                    <span id="modalGuests"></span>
                </div>
                <div class="booking-detail">
                    <span>Price per night:</span>
                    <span id="modalPrice"></span>
                </div>
                <div class="booking-detail">
                    <span>Number of nights:</span>
                    <span id="modalNights"></span>
                </div>
                <div class="booking-total">
                    <span>Total Amount:</span>
                    <span id="modalTotal"></span>
                </div>
            </div>
            
            <form method="POST" action="" id="bookingForm">
                <input type="hidden" name="room_id" id="modalRoomId">
                <input type="hidden" name="check_in" id="modalFormCheckIn">
                <input type="hidden" name="check_out" id="modalFormCheckOut">
                <input type="hidden" name="guests" id="modalFormGuests">
                
                <div class="form-group">
                    <label for="special_requests">Special Requests (Optional):</label>
                    <textarea id="special_requests" name="special_requests" rows="3" placeholder="Any special requirements or requests..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                </div>
                
                <div class="action-buttons" style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="book_room" class="btn btn-success" style="flex: 1;">
                        ✅ Confirm Booking
                    </button>
                    <button type="button" class="btn" onclick="closeBookingModal()" style="background: #6c757d; color: white;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Set minimum dates and handle date validation
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowStr = tomorrow.toISOString().split('T')[0];
        
        const checkIn = document.getElementById('check_in');
        const checkOut = document.getElementById('check_out');
        
        if (checkIn) {
            checkIn.min = today;
            if (!checkIn.value) {
                checkIn.value = today;
            }
        }
        
        if (checkOut) {
            checkOut.min = tomorrowStr;
            if (!checkOut.value) {
                checkOut.value = tomorrowStr;
            }
        }
        
        // Update checkout min date when checkin changes
        if (checkIn && checkOut) {
            checkIn.addEventListener('change', function() {
                const newMin = new Date(this.value);
                newMin.setDate(newMin.getDate() + 1);
                checkOut.min = newMin.toISOString().split('T')[0];
                
                // If current checkout is before new min, update it
                if (new Date(checkOut.value) < newMin) {
                    checkOut.value = checkOut.min;
                }
            });
        }

        // Auto-refresh rooms every 30 seconds to show real-time availability
        setInterval(function() {
            if (document.getElementById('check_in').value && document.getElementById('check_out').value) {
                // Only refresh if search criteria are set
                document.getElementById('searchForm').submit();
            }
        }, 30000); // 30 seconds
    });

    function openBookingModal(roomId, roomName, roomPrice, roomType) {
        const checkIn = document.getElementById('check_in').value;
        const checkOut = document.getElementById('check_out').value;
        const guests = document.getElementById('guests').value;
        
        if (!checkIn || !checkOut) {
            alert('Please select both check-in and check-out dates');
            return;
        }
        
        // Calculate nights and total
        const checkInDate = new Date(checkIn);
        const checkOutDate = new Date(checkOut);
        const nights = (checkOutDate - checkInDate) / (1000 * 60 * 60 * 24);
        const total = roomPrice * nights;
        
        // Update modal content
        document.getElementById('modalRoomId').value = roomId;
        document.getElementById('modalRoomName').textContent = roomName;
        document.getElementById('modalRoomType').textContent = roomType;
        document.getElementById('modalCheckIn').textContent = formatDate(checkIn);
        document.getElementById('modalCheckOut').textContent = formatDate(checkOut);
        document.getElementById('modalGuests').textContent = guests + ' guest' + (guests > 1 ? 's' : '');
        document.getElementById('modalPrice').textContent = 'Rs' + roomPrice.toFixed(2);
        document.getElementById('modalNights').textContent = nights;
        document.getElementById('modalTotal').textContent = 'Rs' + total.toFixed(2);
        
        // Update hidden form fields
        document.getElementById('modalFormCheckIn').value = checkIn;
        document.getElementById('modalFormCheckOut').value = checkOut;
        document.getElementById('modalFormGuests').value = guests;
        
        // Show modal
        document.getElementById('bookingModal').style.display = 'block';
    }

    function closeBookingModal() {
        document.getElementById('bookingModal').style.display = 'none';
    }

    function formatDate(dateString) {
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        return new Date(dateString).toLocaleDateString('en-US', options);
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('bookingModal');
        if (event.target == modal) {
            closeBookingModal();
        }
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.display = 'none';
        });
    }, 5000);

    // Handle form submission with loading state
    document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
        submitBtn.disabled = true;
        
        // Form will submit normally, this just shows loading state
    });

    // Remove room from display after booking (for better UX)
    function removeBookedRoom(roomId) {
        const roomElement = document.getElementById('room-' + roomId);
        if (roomElement) {
            roomElement.style.opacity = '0.5';
            roomElement.style.pointerEvents = 'none';
            
            // Show booked message
            const availabilityBadge = roomElement.querySelector('.availability-badge');
            if (availabilityBadge) {
                availabilityBadge.textContent = '❌ Booked';
                availabilityBadge.style.background = '#dc3545';
            }
            
            const bookButton = roomElement.querySelector('.btn-book');
            if (bookButton) {
                bookButton.textContent = 'Already Booked';
                bookButton.style.background = '#6c757d';
            }
        }
    }
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>