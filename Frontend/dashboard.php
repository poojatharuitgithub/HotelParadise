<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = "Dashboard";
include 'header.php';
include '../Logical_Database/database.php';

// Get counts
$user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$room_count = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$booking_count = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$my_bookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$my_bookings->execute([$_SESSION['user_id']]);
$my_booking_count = $my_bookings->fetchColumn();
?>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 100px auto 50px;
    padding: 20px;
}

.welcome-banner {
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: white;
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 30px;
    text-align: center;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-top: 4px solid #0077b6;
}

.stat-card i {
    font-size: 2.5rem;
    color: #0077b6;
    margin-bottom: 15px;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #333;
    margin: 10px 0;
}

.stat-label {
    color: #666;
    font-size: 1rem;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 30px;
}

.quick-link {
    display: block;
    background: #0077b6;
    color: white;
    padding: 15px;
    text-align: center;
    text-decoration: none;
    border-radius: 8px;
    transition: 0.3s;
}

.quick-link:hover {
    background: #005885;
    transform: translateY(-2px);
}
</style>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 🎉</h1>
        <p>Here's your dashboard overview</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-number"><?php echo $user_count; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-bed"></i>
            <div class="stat-number"><?php echo $room_count; ?></div>
            <div class="stat-label">Available Rooms</div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-calendar-check"></i>
            <div class="stat-number"><?php echo $booking_count; ?></div>
            <div class="stat-label">Total Bookings</div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-user-check"></i>
            <div class="stat-number"><?php echo $my_booking_count; ?></div>
            <div class="stat-label">My Bookings</div>
        </div>
    </div>

    <div class="quick-links">
        <a href="rooms.php" class="quick-link">
            <i class="fas fa-bed"></i><br>
            Book a Room
        </a>
        <a href="view_data.php" class="quick-link">
            <i class="fas fa-database"></i><br>
            View All Data
        </a>
        <a href="contact.php" class="quick-link">
            <i class="fas fa-envelope"></i><br>
            Contact Support
        </a>
        <a href="logout.php" class="quick-link">
            <i class="fas fa-sign-out-alt"></i><br>
            Logout
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>