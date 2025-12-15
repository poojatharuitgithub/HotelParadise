<?php
session_start();
$pageTitle = "User Dashboard";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'header.php';
include '../Logical_Database/database.php';

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT first_name, last_name, email, phone FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch user bookings
$stmt = $pdo->prepare("
    SELECT b.*, r.name AS room_name 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<style>
.dashboard-container {
    max-width: 1100px;
    margin: 50px auto;
    padding: 20px;
}

.section {
    background: white;
    padding: 25px;
    margin-bottom: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.section h2 {
    color: #0077b6;
    margin-bottom: 15px;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.table th, 
.table td {
    border-bottom: 1px solid #ddd;
    padding: 12px;
}

.table th {
    background: #0077b6;
    color: white;
}

.status-badge {
    padding: 5px 10px;
    border-radius: 10px;
    font-weight: bold;
    font-size: 0.9rem;
}

.pending { background: #fff3cd; color: #856404; }
.confirmed { background: #e8f5e9; color: #2e7d32; }
.cancelled { background: #ffebee; color: #c62828; }
.completed { background: #d1ecf1; color: #0c5460; }

.btn-cancel {
    padding: 6px 10px;
    background: #dc3545;
    color: white;
    border-radius: 5px;
    text-decoration: none;
}

.btn-cancel:hover {
    background: #c82333;
}
</style>

<div class="dashboard-container">

    <!-- USER PROFILE -->
    <div class="section">
        <h2>Your Profile</h2>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
    </div>

    <!-- BOOKINGS TABLE -->
    <div class="section">
        <h2> Your Bookings</h2>

        <?php if (empty($bookings)): ?>
            <p style="text-align:center; color:#777; padding:20px;">You have no bookings yet.</p>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Room</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td>#<?php echo $b['id']; ?></td>
                        <td><?php echo htmlspecialchars($b['room_name']); ?></td>
                        <td><?php echo date("M j, Y", strtotime($b['check_in'])); ?></td>
                        <td><?php echo date("M j, Y", strtotime($b['check_out'])); ?></td>
                        <td>Rs<?php echo number_format($b['total_amount'], 2); ?></td>

                        <td>
                            <span class="status-badge <?php echo $b['status']; ?>">
                                <?php echo ucfirst($b['status']); ?>
                            </span>
                        </td>

                        <td>
                            <?php if ($b['status'] == "pending"): ?>
                                <a class="btn-cancel" href="user_cancel.php?id=<?php echo $b['id']; ?>">Cancel</a>
                            <?php else: ?>
                                <span style="color:#777;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <!-- Add this to your header.php navigation -->
<?php if (isset($_SESSION['user_id'])): ?>
    <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a></li>
<?php endif; ?>
  <a href="cancel_booking.php">booking overal detail</a>
</div>

<?php include 'footer.php'; ?>
