<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = "My Booked Rooms";
include 'header.php';
include '../Logical_Database/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        // Verify the booking belongs to the user
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            // Update booking status to cancelled
            $update_stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            if ($update_stmt->execute([$booking_id])) {
                $success = 'Booking cancelled successfully!';
            } else {
                $error = 'Failed to cancel booking. Please try again.';
            }
        } else {
            $error = 'Booking not found or you do not have permission to cancel it.';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Fetch user's booked rooms
try {
    $user_id = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("
        SELECT b.*, r.name, r.type, r.price, r.capacity, r.size
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.user_id = ? AND b.status = 'confirmed'
        ORDER BY b.check_in DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($bookings)) {
        $message = 'You have no active bookings.';
    }
    
} catch (PDOException $e) {
    $error = 'Error loading bookings: ' . $e->getMessage();
    $bookings = [];
}
?>

<style>
.booked-container {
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

.navigation-links {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.nav-link {
    background: white;
    color: #0077b6;
    padding: 12px 25px;
    border-radius: 25px;
    text-decoration: none;
    font-weight: bold;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}

.nav-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    background: #f8f9fa;
}

.nav-link i {
    font-size: 1.2rem;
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

.no-bookings {
    text-align: center;
    padding: 60px 40px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin: 30px 0;
}

.no-bookings i {
    font-size: 5rem;
    color: #0077b6;
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-bookings h3 {
    color: #2d4059;
    margin-bottom: 15px;
}

.booking-cards {
    display: grid;
    gap: 25px;
}

.booking-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: transform 0.3s ease;
}

.booking-card:hover {
    transform: translateY(-5px);
}

.booking-header {
    background: linear-gradient(135deg, #2d4059, #4a6491);
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.booking-header h3 {
    margin: 0;
    font-size: 1.5rem;
}

.booking-status {
    background: rgba(255,255,255,0.2);
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: bold;
}

.booking-content {
    padding: 30px;
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 30px;
}

@media (max-width: 768px) {
    .booking-content {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}

.room-info {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
}

.room-type {
    display: inline-block;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: bold;
    margin-bottom: 15px;
}

.standard-type { background: #0077b6; color: white; }
.deluxe-type { background: #4361ee; color: white; }
.suite-type { background: #f72585; color: white; }
.presidential-type { background: #4cc9f0; color: white; }
.family-type { background: #ff9e00; color: white; }

.room-name {
    color: #2d4059;
    margin-bottom: 10px;
    font-size: 1.5rem;
}

.room-price {
    font-size: 1.3rem;
    color: #ff6b6b;
    font-weight: bold;
    margin-bottom: 15px;
}

.room-details {
    list-style: none;
    padding: 0;
    margin-bottom: 20px;
}

.room-details li {
    padding: 5px 0;
    color: #555;
    border-bottom: 1px solid #eee;
}

.room-details li:last-child {
    border-bottom: none;
}

.booking-details {
    padding: 20px;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

@media (max-width: 480px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

.detail-item {
    background: white;
    padding: 15px;
    border-radius: 8px;
    border: 1px solid #eee;
}

.detail-item label {
    display: block;
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 5px;
    font-weight: bold;
}

.detail-item .value {
    font-size: 1.1rem;
    color: #2d4059;
    font-weight: bold;
}

.total-amount {
    background: linear-gradient(135deg, #ff6b6b, #ff5252);
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    margin-bottom: 20px;
}

.total-amount label {
    display: block;
    font-size: 1rem;
    margin-bottom: 5px;
    opacity: 0.9;
}

.total-amount .value {
    font-size: 2rem;
    font-weight: bold;
}

.booking-actions {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}

.btn-cancel {
    flex: 1;
    padding: 12px;
    background: #ff6b6b;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: 0.3s;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-cancel:hover {
    background: #ff5252;
    transform: translateY(-2px);
}

.btn-view-invoice {
    flex: 1;
    padding: 12px;
    background: #0077b6;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    cursor: pointer;
    transition: 0.3s;
    font-weight: bold;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-view-invoice:hover {
    background: #005a8d;
    transform: translateY(-2px);
}

.booking-id {
    font-size: 0.8rem;
    color: #888;
    margin-top: 10px;
    text-align: center;
}

.current-booking {
    border-left: 5px solid #4CAF50;
}

.past-booking {
    border-left: 5px solid #9E9E9E;
    opacity: 0.8;
}

.future-booking {
    border-left: 5px solid #2196F3;
}
</style>

<div class="booked-container">
    <div class="welcome-message">
        <h1>My Booked Rooms</h1>
        <p>Manage your room bookings and view booking details</p>
        
        <div class="navigation-links">
            <a href="rooms.php" class="nav-link">
                <i class="fas fa-bed"></i> Browse Available Rooms
            </a>
            <a href="profile.php" class="nav-link">
                <i class="fas fa-user"></i> My Profile
            </a>
            <a href="logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (isset($message) && empty($bookings)): ?>
        <div class="no-bookings">
            <i class="fas fa-calendar-times"></i>
            <h3>No Active Bookings</h3>
            <p><?php echo $message; ?></p>
            <a href="rooms.php" class="nav-link" style="margin-top: 20px;">
                <i class="fas fa-bed"></i> Browse Available Rooms
            </a>
        </div>
    <?php elseif (!empty($bookings)): ?>
        <div class="booking-cards">
            <?php foreach ($bookings as $booking): 
                $check_in = new DateTime($booking['check_in']);
                $check_out = new DateTime($booking['check_out']);
                $today = new DateTime();
                $nights = $check_in->diff($check_out)->days;
                
                // Determine booking status
                if ($today < $check_in) {
                    $status_class = 'future-booking';
                    $status_text = 'Upcoming';
                } elseif ($today <= $check_out) {
                    $status_class = 'current-booking';
                    $status_text = 'Active';
                } else {
                    $status_class = 'past-booking';
                    $status_text = 'Completed';
                }
            ?>
                <div class="booking-card <?php echo $status_class; ?>">
                    <div class="booking-header">
                        <h3>Booking #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                        <div class="booking-status"><?php echo $status_text; ?></div>
                    </div>
                    
                    <div class="booking-content">
                        <div class="room-info">
                            <span class="room-type <?php echo strtolower($booking['type']) . '-type'; ?>">
                                <?php echo ucfirst($booking['type']); ?>
                            </span>
                            <h4 class="room-name"><?php echo htmlspecialchars($booking['name']); ?></h4>
                            <div class="room-price">Rs<?php echo number_format($booking['price'], 2); ?>/night</div>
                            
                            <ul class="room-details">
                                <li><strong>Room #:</strong> <?php echo str_pad($booking['room_id'], 3, '0', STR_PAD_LEFT); ?></li>
                                <li><strong>Capacity:</strong> <?php echo $booking['capacity']; ?> Guests</li>
                                <li><strong>Size:</strong> <?php echo $booking['size']; ?> sq ft</li>
                                <li><strong>Guests:</strong> <?php echo $booking['guests']; ?></li>
                            </ul>
                        </div>
                        
                        <div class="booking-details">
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <label><i class="fas fa-calendar-check"></i> Check-in Date</label>
                                    <div class="value"><?php echo $check_in->format('F d, Y'); ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <label><i class="fas fa-calendar-times"></i> Check-out Date</label>
                                    <div class="value"><?php echo $check_out->format('F d, Y'); ?></div>
                                </div>
                                
                                <div class="detail-item">
                                    <label><i class="fas fa-moon"></i> Total Nights</label>
                                    <div class="value"><?php echo $nights; ?> nights</div>
                                </div>
                                
                                <div class="detail-item">
                                    <label><i class="fas fa-users"></i> Number of Guests</label>
                                    <div class="value"><?php echo $booking['guests']; ?> guest<?php echo $booking['guests'] > 1 ? 's' : ''; ?></div>
                                </div>
                            </div>
                            
                            <div class="total-amount">
                                <label>Total Amount</label>
                                <div class="value">Rs<?php echo number_format($booking['total_amount'], 2); ?></div>
                            </div>
                            
                            <div class="booking-actions">
                                <?php if ($today < $check_in): ?>
                                    <form method="POST" action="" style="flex: 1;">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="cancel_booking" class="btn-cancel" 
                                                onclick="return confirm('Are you sure you want to cancel this booking?')">
                                            <i class="fas fa-times-circle"></i> Cancel Booking
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <a href="invoice.php?booking_id=<?php echo $booking['id']; ?>" class="btn-view-invoice">
                                    <i class="fas fa-file-invoice"></i> View Invoice
                                </a>
                            </div>
                            
                            <div class="booking-id">
                                Booking ID: <?php echo $booking['id']; ?> | 
                                Room ID: <?php echo $booking['room_id']; ?> | 
                                Created: <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
// Add confirmation for cancellation
document.addEventListener('DOMContentLoaded', function() {
    const cancelForms = document.querySelectorAll('form[action=""]');
    
    cancelForms.forEach(form => {
        const cancelBtn = form.querySelector('button[name="cancel_booking"]');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
                    e.preventDefault();
                }
            });
        }
    });
});
</script>

<?php include 'footer.php'; ?>