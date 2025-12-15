<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = "Available Rooms";
include 'header.php';
include '../Logical_Database/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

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

    // Validate dates
    if (strtotime($check_in) >= strtotime($check_out)) {
        $error = 'Check-out date must be after check-in date';
    } else {
        try {
            // Check if room is available for the selected dates
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE room_id = ? AND status IN ('pending', 'confirmed') AND (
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
                    $success = 'Room booked successfully! Total amount: Rs' . number_format($total_amount, 2);
                    // Clear search parameters after successful booking
                    $check_in = $check_out = '';
                    $guests = 1;
                    $room_type = '';
                } else {
                    $error = 'Booking failed. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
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
    <title>Available Rooms - Luxury Hotel</title>
    <style>
        :root {
            --primary: #0077b6;
            --primary-dark: #005885;
            --primary-light: #00b4d8;
            --secondary: #ff6b6b;
            --accent: #ffd166;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --transition: all 0.3s ease;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background: #f5f7fa;
        }

        .rooms-container {
            max-width: 1400px;
            margin: 80px auto 30px;
            padding: 0 20px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .welcome-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 40px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(50px, -50px);
        }

        .welcome-card h1 {
            font-size: 2.8rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .welcome-card p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            background: var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--dark);
            margin: 0 auto 20px;
        }

        .search-section {
            background: white;
            padding: 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            position: relative;
            z-index: 10;
        }

        .search-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .search-header h2 {
            color: var(--primary);
            font-size: 1.8rem;
        }

        .search-toggle {
            background: var(--light);
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: var(--transition);
        }

        .search-toggle:hover {
            background: var(--primary-light);
            color: white;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(0, 180, 216, 0.1);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 119, 182, 0.3);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .results-section {
            margin-top: 30px;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .results-count {
            font-size: 1.3rem;
            color: var(--primary);
            font-weight: 600;
        }

        .sort-options {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .sort-select {
            padding: 8px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            background: white;
            font-size: 0.9rem;
        }

        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .room-card {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
        }

        .room-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .room-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--success);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        .room-image {
            width: 100%;
            height: 220px;
            background: linear-gradient(45deg, var(--primary), var(--primary-light));
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .room-image-content {
            text-align: center;
            z-index: 1;
        }

        .room-icon {
            font-size: 3.5rem;
            margin-bottom: 10px;
            filter: drop-shadow(0 2px 5px rgba(0,0,0,0.2));
        }

        .room-type {
            font-size: 0.9rem;
            opacity: 0.9;
            background: rgba(255,255,255,0.2);
            padding: 3px 10px;
            border-radius: 15px;
        }

        .room-content {
            padding: 25px;
        }

        .room-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .room-title {
            font-size: 1.4rem;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .room-price {
            font-size: 1.5rem;
            color: var(--secondary);
            font-weight: 700;
            text-align: right;
        }

        .room-price span {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: normal;
        }

        .room-features {
            list-style: none;
            padding: 0;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .room-features li {
            padding: 5px 0;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .room-features li i {
            color: var(--primary);
            width: 16px;
        }

        .room-description {
            color: var(--gray);
            margin-bottom: 20px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .booking-summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .nights-count {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 5px;
        }

        .total-price {
            font-size: 1.3rem;
            color: var(--success);
            font-weight: 700;
        }

        .booking-form {
            margin-top: 15px;
        }

        .btn-book {
            width: 100%;
            padding: 14px;
            background: var(--success);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-book:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-book:disabled {
            background: var(--gray);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .date-required {
            text-align: center;
            color: var(--danger);
            font-size: 0.85rem;
            margin-top: 8px;
        }

        .no-rooms {
            text-align: center;
            padding: 60px 30px;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            grid-column: 1 / -1;
        }

        .no-rooms-icon {
            font-size: 4rem;
            color: var(--primary-light);
            margin-bottom: 20px;
        }

        .no-rooms h3 {
            color: var(--primary);
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .no-rooms p {
            color: var(--gray);
            max-width: 500px;
            margin: 0 auto 25px;
        }

        .filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-tag {
            background: var(--primary-light);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .filter-tag button {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .rooms-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .rooms-container {
                margin-top: 70px;
                padding: 0 15px;
            }

            .welcome-card {
                padding: 30px 20px;
            }

            .welcome-card h1 {
                font-size: 2.2rem;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .rooms-grid {
                grid-template-columns: 1fr;
            }

            .results-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .room-features {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .welcome-card h1 {
                font-size: 1.8rem;
            }

            .room-header {
                flex-direction: column;
                gap: 10px;
            }

            .room-price {
                text-align: left;
            }
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Room type colors */
        .room-type-single { background: linear-gradient(45deg, #0077b6, #00b4d8); }
        .room-type-double { background: linear-gradient(45deg, #28a745, #20c997); }
        .room-type-suite { background: linear-gradient(45deg, #6f42c1, #e83e8c); }
        .room-type-deluxe { background: linear-gradient(45deg, #fd7e14, #ffc107); }
    </style>
</head>
<body>
    <div class="rooms-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-card">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </div>
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
                <p>Discover and book from our premium selection of available rooms</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Search Section -->
        <div class="search-section">
            <div class="search-header">
                <h2>Find Your Perfect Room</h2>
                <button class="search-toggle" id="searchToggle">
                    <i class="fas fa-sliders-h"></i>
                    Adjust Search
                </button>
            </div>

            <!-- Active Filters -->
            <?php if (!empty($check_in) || !empty($room_type) || $guests > 1): ?>
                <div class="filter-tags">
                    <?php if (!empty($check_in) && !empty($check_out)): ?>
                        <div class="filter-tag">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('M j', strtotime($check_in)); ?> - <?php echo date('M j, Y', strtotime($check_out)); ?>
                            <button onclick="clearFilter('dates')"><i class="fas fa-times"></i></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($room_type)): ?>
                        <div class="filter-tag">
                            <i class="fas fa-bed"></i>
                            <?php echo htmlspecialchars($room_type); ?>
                            <button onclick="clearFilter('room_type')"><i class="fas fa-times"></i></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($guests > 1): ?>
                        <div class="filter-tag">
                            <i class="fas fa-users"></i>
                            <?php echo $guests; ?> Guests
                            <button onclick="clearFilter('guests')"><i class="fas fa-times"></i></button>
                        </div>
                    <?php endif; ?>
                    
                    <a href="?" class="filter-tag" style="background: var(--secondary);">
                        <i class="fas fa-times"></i>
                        Clear All
                    </a>
                </div>
            <?php endif; ?>

            <form method="GET" action="" class="search-form" id="searchForm">
                <div class="form-group">
                    <label for="check_in"><i class="fas fa-sign-in-alt"></i> Check-in Date</label>
                    <input type="date" id="check_in" name="check_in" class="form-control" 
                           value="<?php echo htmlspecialchars($check_in); ?>" 
                           min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="check_out"><i class="fas fa-sign-out-alt"></i> Check-out Date</label>
                    <input type="date" id="check_out" name="check_out" class="form-control" 
                           value="<?php echo htmlspecialchars($check_out); ?>" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="guests"><i class="fas fa-users"></i> Number of Guests</label>
                    <select id="guests" name="guests" class="form-control">
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $guests == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Guest<?php echo $i > 1 ? 's' : ''; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="room_type"><i class="fas fa-bed"></i> Room Type</label>
                    <select id="room_type" name="room_type" class="form-control">
                        <option value="">All Room Types</option>
                        <option value="Single" <?php echo $room_type == 'Single' ? 'selected' : ''; ?>>Single Room</option>
                        <option value="Double" <?php echo $room_type == 'Double' ? 'selected' : ''; ?>>Double Room</option>
                        <option value="Suite" <?php echo $room_type == 'Suite' ? 'selected' : ''; ?>>Suite</option>
                        <option value="Deluxe" <?php echo $room_type == 'Deluxe' ? 'selected' : ''; ?>>Deluxe Room</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Search Available Rooms
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Section -->
        <div class="results-section">
            <?php if (!empty($rooms)): ?>
                <div class="results-header">
                    <div class="results-count">
                        <?php echo count($rooms); ?> Room<?php echo count($rooms) > 1 ? 's' : ''; ?> Available
                        <?php if (!empty($check_in) && !empty($check_out)): ?>
                            for your stay from <?php echo date('M j', strtotime($check_in)); ?> to <?php echo date('M j, Y', strtotime($check_out)); ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="sort-options">
                        <label for="sort">Sort by:</label>
                        <select id="sort" class="sort-select" onchange="sortRooms(this.value)">
                            <option value="price_asc">Price: Low to High</option>
                            <option value="price_desc">Price: High to Low</option>
                            <option value="capacity">Capacity</option>
                            <option value="type">Room Type</option>
                        </select>
                    </div>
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
                        
                        // Room type styling
                        $room_type_class = 'room-type-' . strtolower($room['type']);
                        // $room_icons = [
                        //     'Single' => '👤',
                        //     'Double' => '👥', 
                        //     'Suite' => '🏠',
                        //     'Deluxe' => '⭐'
                        // ];


                       $room_icons = [
    'Single' => '<img src="images/singleroom.jpg" class="room-icon">',
    'Double' => '<img src="images/doubleroom.jpg" class="room-icon">',
    'Suite'  => '<img src="images/suiteroom.jpg" class="room-icon">',
    'Deluxe' => '<img src="images/deluxroom.jpg" class="room-icon">'
];

                        $room_icon = $room_icons[$room['type']] ?? '....';
                    ?>
                        <div class="room-card" data-price="<?php echo $room['price']; ?>" 
                             data-capacity="<?php echo $room['capacity']; ?>" 
                             data-type="<?php echo $room['type']; ?>">
                            <div class="room-badge">Available</div>
                            
                            <div class="room-image <?php echo $room_type_class; ?>">
                                <div class="room-image-content">
                                    <div class="room-icon"><?php echo $room_icon; ?></div>
                                    <div class="room-type"><?php echo htmlspecialchars($room['type']); ?> Room</div>
                                </div>
                            </div>
                            
                            <div class="room-content">
                                <div class="room-header">
                                    <div>
                                        <h3 class="room-title"><?php echo htmlspecialchars($room['name']); ?></h3>
                                        <div class="room-features">
                                            <li><i class="fas fa-user"></i> <?php echo $room['capacity']; ?> Guests max</li>
                                            <li><i class="fas fa-expand-arrows-alt"></i> <?php echo $room['size']; ?> sq ft</li>
                                            <li><i class="fas fa-wifi"></i> Free WiFi</li>
                                            <li><i class="fas fa-tv"></i> Smart TV</li>
                                        </div>
                                    </div>
                                    <div class="room-price">
                                        Rs<?php echo number_format($room['price'], 2); ?>
                                        <span>/night</span>
                                    </div>
                                </div>
                                
                                <p class="room-description">
                                    <?php echo htmlspecialchars($room['description']); ?>
                                </p>
                                
                                <?php if (!empty($check_in) && !empty($check_out) && $nights > 0): ?>
                                    <div class="booking-summary">
                                        <div class="nights-count">
                                            <?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?> total
                                        </div>
                                        <div class="total-price">
                                            Rs<?php echo number_format($total_price, 2); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="booking-form">
                                    <form method="POST" action="">
                                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                        <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                                        <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                                        <input type="hidden" name="guests" value="<?php echo htmlspecialchars($guests); ?>">
                                        
                                        <button type="submit" name="book_room" class="btn-book" 
                                            <?php echo (empty($check_in) || empty($check_out)) ? 'disabled' : ''; ?>>
                                            <i class="fas fa-calendar-check"></i>
                                            Book Now
                                        </button>
                                        
                                        <?php if (empty($check_in) || empty($check_out)): ?>
                                            <p class="date-required">
                                                Please select check-in and check-out dates to book
                                            </p>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-rooms">
                    <div class="no-rooms-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <h3>No Available Rooms Found</h3>
                    <p><?php echo $no_rooms_message ?? 'Please try different search criteria or check back later.'; ?></p>
                    <?php if (!empty($check_in) || !empty($room_type) || $guests > 1): ?>
                        <a href="?" class="btn btn-primary" style="margin-top: 15px;">
                            <i class="fas fa-list"></i>
                            View All Available Rooms
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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

            // Toggle search form visibility on mobile
            const searchToggle = document.getElementById('searchToggle');
            const searchForm = document.getElementById('searchForm');
            
            if (searchToggle && searchForm) {
                searchToggle.addEventListener('click', function() {
                    searchForm.style.display = searchForm.style.display === 'none' ? 'grid' : 'none';
                    this.innerHTML = searchForm.style.display === 'none' ? 
                        '<i class="fas fa-sliders-h"></i> Show Search' : 
                        '<i class="fas fa-sliders-h"></i> Hide Search';
                });
                
                // Hide search form on mobile by default
                if (window.innerWidth < 768) {
                    searchForm.style.display = 'none';
                    searchToggle.innerHTML = '<i class="fas fa-sliders-h"></i> Show Search';
                }
            }
        });

        // Clear individual filters
        function clearFilter(type) {
            const url = new URL(window.location.href);
            
            switch(type) {
                case 'dates':
                    url.searchParams.delete('check_in');
                    url.searchParams.delete('check_out');
                    break;
                case 'room_type':
                    url.searchParams.delete('room_type');
                    break;
                case 'guests':
                    url.searchParams.delete('guests');
                    break;
            }
            
            window.location.href = url.toString();
        }

        // Sort rooms
        function sortRooms(criteria) {
            const roomsGrid = document.getElementById('roomsGrid');
            const rooms = Array.from(roomsGrid.getElementsByClassName('room-card'));
            
            rooms.sort((a, b) => {
                switch(criteria) {
                    case 'price_asc':
                        return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
                    case 'price_desc':
                        return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
                    case 'capacity':
                        return parseInt(b.dataset.capacity) - parseInt(a.dataset.capacity);
                    case 'type':
                        return a.dataset.type.localeCompare(b.dataset.type);
                    default:
                        return 0;
                }
            });
            
            // Clear and re-append sorted rooms
            roomsGrid.innerHTML = '';
            rooms.forEach(room => roomsGrid.appendChild(room));
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</body>
</html>

<?php include 'footer.php'; ?>