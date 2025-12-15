<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

include '../Logical_Database/database.php';

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    // Verify the booking belongs to the user
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['error'] = "Booking not found or you don't have permission to cancel it.";
        header("Location: dashboard.php");
        exit();
    }
    
    // Check if booking can be cancelled (only upcoming bookings)
    $check_in = new DateTime($booking['check_in']);
    $today = new DateTime();
    
    if ($today >= $check_in) {
        $_SESSION['error'] = "Cannot cancel a booking that has already started or passed.";
        header("Location: dashboard.php");
        exit();
    }
    
    // Update booking status to cancelled
    $update_stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
    $update_stmt->execute([$booking_id]);
    
    $_SESSION['success'] = "Booking #" . $booking_id . " has been cancelled successfully.";
    header("Location: dashboard.php");
    exit();
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: dashboard.php");
    exit();
}
?>