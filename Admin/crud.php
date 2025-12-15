<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Only allow access if user is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header('Location: login.php');
//     exit();
// }

$pageTitle = "Admin - Data Management";
include '../Frontend/header.php';
include 'Admin_header.php';
include '../Logical_Database/database.php';

// Initialize variables
$success = '';
$error = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if users table has role column, if not add it
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
    $role_column_exists = $stmt->fetch();
    
    if (!$role_column_exists) {
        // Add role column to users table
        $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'");
        
        // Set first user as admin
        $pdo->exec("UPDATE users SET role = 'admin' WHERE id = 1");
        
        $success = 'Database updated successfully! Added role column to users table.';
    }
} catch (PDOException $e) {
    $error = 'Database setup error: ' . $e->getMessage();
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Invalid form submission';
    } else {
        $action = $_POST['action'] ?? '';
        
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

.admin-header h1 {
    margin: 0 0 10px 0;
    font-size: 2.5rem;
}

.admin-header p {
    margin: 0;
    opacity: 0.9;
    font-size: 1.1rem;
}

.table-section {
    margin-bottom: 40px;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.table-section h2 {
    color: #0077b6;
    margin-bottom: 20px;
    border-bottom: 2px solid #0077b6;
    padding-bottom: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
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
    vertical-align: top;
}

.data-table th {
    background: #0077b6;
    color: white;
    font-weight: bold;
}

.data-table tr:hover {
    background: #f5f5f5;
}

.data-table tr:nth-child(even) {
    background: #f9f9f9;
}

.no-data {
    text-align: center;
    padding: 40px;
    color: #666;
    font-style: italic;
}

.count-badge {
    background: #ff6b6b;
    color: white;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.9rem;
    font-weight: bold;
}

.actions-cell {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.btn {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.8rem;
    transition: 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.btn-sm {
    padding: 4px 8px;
    font-size: 0.75rem;
}

.btn-danger {
    background: #dc3545;
    color: white;
}

.btn-danger:hover {
    background: #c82333;
}

.btn-warning {
    background: #ffc107;
    color: #212529;
}

.btn-warning:hover {
    background: #e0a800;
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-success:hover {
    background: #218838;
}

.btn-info {
    background: #17a2b8;
    color: white;
}

.btn-info:hover {
    background: #138496;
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

.status-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.status-confirmed {
    background: #e8f5e8;
    color: #2e7d32;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.status-completed {
    background: #d1ecf1;
    color: #0c5460;
}

.role-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.role-admin {
    background: #0077b6;
    color: white;
}

.role-user {
    background: #6c757d;
    color: white;
}

.availability-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.available {
    background: #e8f5e8;
    color: #2e7d32;
}

.unavailable {
    background: #f8d7da;
    color: #721c24;
}

.modal {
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

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

.form-group select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.price {
    font-weight: bold;
    color: #0077b6;
}

.user-email {
    font-size: 0.9rem;
    color: #666;
}

.db-setup-info {
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 20px;
    text-align: center;
}

.db-setup-info h3 {
    color: #1976d2;
    margin: 0 0 10px 0;
}
</style>

<div class="data-container">
    <div class="admin-header">
        <h1> Admin Data Management</h1>
        <p>Manage users, rooms, and bookings with full CRUD operations</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Database Setup Info -->
    <div class="db-setup-info">
        <h3> Database Status</h3>
        <p>All database tables are automatically checked and created if missing.</p>
        <p><strong>Note:</strong> First user is automatically set as admin.</p>
    </div>

    <!-- Users Table -->
    <div class="table-section">
        <h2>
             Users Management 
            <span class="count-badge"><?php
                $stmt = $pdo->query("SELECT COUNT(*) FROM users");
                echo $stmt->fetchColumn();
            ?> users</span>
        </h2>
        <?php
        try {
            // Check if role column exists, if not use default 'user' role
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
            $role_exists = $stmt->fetch();
            
            if ($role_exists) {
                $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, role, created_at FROM users ORDER BY created_at DESC");
            } else {
                $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, 'user' as role, created_at FROM users ORDER BY created_at DESC");
            }
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = 'Error loading users: ' . $e->getMessage();
            $users = [];
        }
        ?>
        
        <?php if (empty($users)): ?>
            <p class="no-data">No users found</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                            <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td class="actions-cell">
                            <?php if ($user['id'] != ($_SESSION['user_id'] ?? 0)): ?>
                                <button class="btn btn-warning btn-sm" onclick="openRoleModal(<?php echo $user['id']; ?>, '<?php echo $user['role']; ?>')">
                                    <i class="fas fa-user-cog"></i> Role
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="openDeleteModal('user', <?php echo $user['id']; ?>, '<?php echo addslashes($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            <?php else: ?>
                                <span style="color: #666; font-size: 0.8rem;">Current User</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Rooms Table -->
    <div class="table-section">
        <h2>
            Rooms Management 
            <span class="count-badge"><?php
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) FROM rooms");
                    echo $stmt->fetchColumn();
                } catch (PDOException $e) {
                    echo '0';
                }
            ?> rooms</span>
        </h2>
        <?php
        try {
            $stmt = $pdo->query("SELECT * FROM rooms ORDER BY price ASC");
            $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = 'Error loading rooms: ' . $e->getMessage();
            $rooms = [];
        }
        ?>
        
        <?php if (empty($rooms)): ?>
            <p class="no-data">No rooms found. <a href="setup_database.php" style="color: #0077b6; text-decoration: underline;">Setup sample data</a></p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name & Type</th>
                        <th>Price</th>
                        <th>Capacity</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?php echo $room['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($room['name']); ?></strong>
                            <div style="color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($room['type']); ?></div>
                        </td>
                        <td class="price">Rs<?php echo number_format($room['price'], 2); ?></td>
                        <td><?php echo $room['capacity']; ?> guests</td>
                        <td><?php echo $room['size']; ?> sq ft</td>
                        <td>
                            <span class="availability-badge <?php echo $room['available'] ? 'available' : 'unavailable'; ?>">
                                <?php echo $room['available'] ? 'Available' : 'Unavailable'; ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a href="admin_rooms.php" class="btn btn-info btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php if ($room['available']): ?>
                                <button class="btn btn-warning btn-sm" onclick="toggleRoomAvailability(<?php echo $room['id']; ?>, 0)">
                                    <i class="fas fa-times"></i> Unavailable
                                </button>
                            <?php else: ?>
                                <button class="btn btn-success btn-sm" onclick="toggleRoomAvailability(<?php echo $room['id']; ?>, 1)">
                                    <i class="fas fa-check"></i> Available
                                </button>
                            <?php endif; ?>
                            <button class="btn btn-danger btn-sm" onclick="openDeleteModal('room', <?php echo $room['id']; ?>, '<?php echo addslashes($room['name']); ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Bookings Table -->
    <div class="table-section">
        <h2>
             Bookings Management 
            <span class="count-badge"><?php
                try {
                    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
                    echo $stmt->fetchColumn();
                } catch (PDOException $e) {
                    echo '0';
                }
            ?> bookings</span>
        </h2>
        <?php
        try {
            $stmt = $pdo->query("SELECT b.*, u.first_name, u.last_name, r.name as room_name 
                                FROM bookings b 
                                JOIN users u ON b.user_id = u.id 
                                JOIN rooms r ON b.room_id = r.id 
                                ORDER BY b.created_at DESC");
            $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = 'Error loading bookings: ' . $e->getMessage();
            $bookings = [];
        }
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
                        <th>Dates</th>
                        <th>Guests</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Booked</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                        <td>
                            <div style="font-size: 0.9rem;">
                                <strong>Check-in:</strong> <?php echo date('M j, Y', strtotime($booking['check_in'])); ?><br>
                                <strong>Check-out:</strong> <?php echo date('M j, Y', strtotime($booking['check_out'])); ?>
                            </div>
                        </td>
                        <td><?php echo $booking['guests']; ?> guests</td>
                        <td class="price">Rs<?php echo number_format($booking['total_amount'], 2); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($booking['created_at'])); ?></td>
                        <td class="actions-cell">
                            <button class="btn btn-info btn-sm" onclick="openStatusModal(<?php echo $booking['id']; ?>, '<?php echo $booking['status']; ?>')">
                                <i class="fas fa-sync"></i> Status
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="openDeleteModal('booking', <?php echo $booking['id']; ?>, 'Booking #<?php echo $booking['id']; ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteModal()">&times;</span>
        <h2>Delete Confirmation</h2>
        <p>Are you sure you want to delete <strong id="deleteItemName"></strong>?</p>
        <p class="alert alert-error"><strong>Warning:</strong> This action cannot be undone!</p>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" id="deleteAction">
            <input type="hidden" name="user_id" id="deleteUserId">
            <input type="hidden" name="room_id" id="deleteRoomId">
            <input type="hidden" name="booking_id" id="deleteBookingId">
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-danger">Delete</button>
                <button type="button" class="btn" onclick="closeDeleteModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeStatusModal()">&times;</span>
        <h2>Update Booking Status</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="update_booking_status">
            <input type="hidden" name="booking_id" id="statusBookingId">
            
            <div class="form-group">
                <label for="status">Select Status:</label>
                <select id="status" name="status" required>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary">Update Status</button>
                <button type="button" class="btn" onclick="closeStatusModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Role Update Modal -->
<div id="roleModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeRoleModal()">&times;</span>
        <h2>Update User Role</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="update_user_role">
            <input type="hidden" name="user_id" id="roleUserId">
            
            <div class="form-group">
                <label for="role">Select Role:</label>
                <select id="role" name="role" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary">Update Role</button>
                <button type="button" class="btn" onclick="closeRoleModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functions
function openDeleteModal(type, id, name) {
    document.getElementById('deleteItemName').textContent = name;
    document.getElementById('deleteAction').value = 'delete_' + type;
    
    // Clear all ID fields first
    document.getElementById('deleteUserId').value = '';
    document.getElementById('deleteRoomId').value = '';
    document.getElementById('deleteBookingId').value = '';
    
    // Set the appropriate ID field
    if (type === 'user') {
        document.getElementById('deleteUserId').value = id;
    } else if (type === 'room') {
        document.getElementById('deleteRoomId').value = id;
    } else if (type === 'booking') {
        document.getElementById('deleteBookingId').value = id;
    }
    
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

function openStatusModal(bookingId, currentStatus) {
    document.getElementById('statusBookingId').value = bookingId;
    document.getElementById('status').value = currentStatus;
    document.getElementById('statusModal').style.display = 'block';
}

function closeStatusModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function openRoleModal(userId, currentRole) {
    document.getElementById('roleUserId').value = userId;
    document.getElementById('role').value = currentRole;
    document.getElementById('roleModal').style.display = 'block';
}

function closeRoleModal() {
    document.getElementById('roleModal').style.display = 'none';
}

function toggleRoomAvailability(roomId, available) {
    if (confirm('Are you sure you want to change the room availability?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = 'csrf_token';
        csrfToken.value = '<?php echo $_SESSION['csrf_token']; ?>';
        form.appendChild(csrfToken);
        
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = 'toggle_room_availability';
        form.appendChild(action);
        
        const roomIdInput = document.createElement('input');
        roomIdInput.type = 'hidden';
        roomIdInput.name = 'room_id';
        roomIdInput.value = roomId;
        form.appendChild(roomIdInput);
        
        const availableInput = document.createElement('input');
        availableInput.type = 'hidden';
        availableInput.name = 'available';
        availableInput.value = available;
        form.appendChild(availableInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = ['deleteModal', 'statusModal', 'roleModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.display = 'none';
    });
}, 5000);
</script>

<?php include '../Frontend/footer.php'; ?>