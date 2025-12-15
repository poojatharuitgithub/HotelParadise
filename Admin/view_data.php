<?php
// Include authentication check


$pageTitle = "Admin - Data Management";
// include '../Frontend/header.php';
include 'Admin_header.php';
include '../Logical_Database/database.php';

// Initialize variables
$success = '';
$error = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission';
    } else {
        $action = $_POST['action'] ?? '';
        $table = $_POST['table'] ?? '';
        
        switch ($action) {
            case 'delete_user':
                $user_id = intval($_POST['user_id'] ?? 0);
                if ($user_id > 0) {
                    try {
                        // Check if user has bookings
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
                        $stmt->execute([$user_id]);
                        $has_bookings = $stmt->fetchColumn();
                        
                        if ($has_bookings > 0) {
                            $error = 'Cannot delete user with existing bookings';
                        } else {
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                            if ($stmt->execute([$user_id])) {
                                $success = 'User deleted successfully!';
                            } else {
                                $error = 'Failed to delete user';
                            }
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_room':
                $room_id = intval($_POST['room_id'] ?? 0);
                if ($room_id > 0) {
                    try {
                        // Check if room has bookings
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ?");
                        $stmt->execute([$room_id]);
                        $has_bookings = $stmt->fetchColumn();
                        
                        if ($has_bookings > 0) {
                            $error = 'Cannot delete room with existing bookings';
                        } else {
                            $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                            if ($stmt->execute([$room_id])) {
                                $success = 'Room deleted successfully!';
                            } else {
                                $error = 'Failed to delete room';
                            }
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_booking':
                $booking_id = intval($_POST['booking_id'] ?? 0);
                if ($booking_id > 0) {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
                        if ($stmt->execute([$booking_id])) {
                            $success = 'Booking deleted successfully!';
                        } else {
                            $error = 'Failed to delete booking';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update_booking_status':
                $booking_id = intval($_POST['booking_id'] ?? 0);
                $status = $_POST['status'] ?? '';
                if ($booking_id > 0 && in_array($status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
                    try {
                        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                        if ($stmt->execute([$status, $booking_id])) {
                            $success = 'Booking status updated successfully!';
                        } else {
                            $error = 'Failed to update booking status';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update_user_role':
                $user_id = intval($_POST['user_id'] ?? 0);
                $role = $_POST['role'] ?? '';
                if ($user_id > 0 && in_array($role, ['user', 'admin'])) {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                        if ($stmt->execute([$role, $user_id])) {
                            $success = 'User role updated successfully!';
                        } else {
                            $error = 'Failed to update user role';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'toggle_room_availability':
                $room_id = intval($_POST['room_id'] ?? 0);
                $available = intval($_POST['available'] ?? 0);
                if ($room_id > 0) {
                    try {
                        $stmt = $pdo->prepare("UPDATE rooms SET available = ? WHERE id = ?");
                        if ($stmt->execute([$available, $room_id])) {
                            $success = 'Room availability updated successfully!';
                        } else {
                            $error = 'Failed to update room availability';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
        }
        
        // Regenerate CSRF token after form submission
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
?>


<style>
/* Your existing CSS styles here */
.data-container {
    max-width: 1400px;
    margin: 100px auto 50px;
    padding: 20px;
}

.admin-header {
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: white;
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 30px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}


.table-section {
    margin-bottom: 40px;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.table-section h2 {
    color: #0077b6;
    margin-bottom: 20px;
    border-bottom: 2px solid #0077b6;
    padding-bottom: 10px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.data-table th,
.data-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

.data-table th {
    background: #0077b6;
    color: white;
}

.data-table tr:hover {
    background: #f5f5f5;
}

.data-table tr:nth-child(even) {
    background: #f9f9f9;
}

.no-data {
    text-align: center;
    padding: 20px;
    color: #666;
    font-style: italic;
}

.count-badge {
    background: #ff6b6b;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 0.8rem;
    margin-left: 10px;
}
</style>

<div class="data-container">
    <div class="admin-header">
        <h1>Admin Data Management</h1>
        <p>Welcome,  Manage users, rooms, and bookings</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

   <div class="data-container">
    <h1>Database Data Viewer</h1>
    <p>Welcome, ! Here's your data:</p>

    <!-- Users Table -->
    <div class="table-section">
        <h2>Users <span class="count-badge"><?php
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");
            echo $stmt->fetchColumn();
        ?> records</span></h2>
        <?php
        $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, created_at FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        
        <?php if (empty($users)): ?>
            <p class="no-data">No users found</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                        <td><?php echo $user['created_at']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Rooms Table -->
    <div class="table-section">
        <h2>Rooms <span class="count-badge"><?php
            $stmt = $pdo->query("SELECT COUNT(*) FROM rooms");
            echo $stmt->fetchColumn();
        ?> records</span></h2>
        <?php
        $stmt = $pdo->query("SELECT * FROM rooms ORDER BY price ASC");
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        
        <?php if (empty($rooms)): ?>
            <p class="no-data">No rooms found. <a href="setup_database.php">Setup sample data</a></p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Capacity</th>
                        <th>Size</th>
                        <th>Available</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?php echo $room['id']; ?></td>
                        <td><?php echo htmlspecialchars($room['name']); ?></td>
                        <td><?php echo htmlspecialchars($room['type']); ?></td>
                        <td>$<?php echo number_format($room['price'], 2); ?></td>
                        <td><?php echo $room['capacity']; ?> guests</td>
                        <td><?php echo $room['size']; ?></td>
                        <td><?php echo $room['available'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Bookings Table -->
    <div class="table-section">
        <h2>Bookings <span class="count-badge"><?php
            $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
            echo $stmt->fetchColumn();
        ?> records</span></h2>
        <?php
        $stmt = $pdo->query("SELECT b.*, u.first_name, u.last_name, r.name as room_name 
                            FROM bookings b 
                            JOIN users u ON b.user_id = u.id 
                            JOIN rooms r ON b.room_id = r.id 
                            ORDER BY b.created_at DESC");
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        
        <?php if (empty($bookings)): ?>
            <p class="no-data">No bookings found</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Guests</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Booked At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?php echo $booking['id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                        <td><?php echo $booking['check_in']; ?></td>
                        <td><?php echo $booking['check_out']; ?></td>
                        <td><?php echo $booking['guests']; ?></td>
                        <td>$<?php echo number_format($booking['total_amount'], 2); ?></td>
                        <td>
                            <span style="color: 
                                <?php echo $booking['status'] == 'confirmed' ? 'green' : 
                                      ($booking['status'] == 'cancelled' ? 'red' : 'blue'); ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $booking['created_at']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>


</div>

<?php include '../Frontend/footer.php'; ?>