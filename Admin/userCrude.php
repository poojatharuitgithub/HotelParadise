<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
    
}


//Only allow access if user is admin
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header('Location: login.php');
//     exit();
// }


$pageTitle = "Admin - Users Management";
include '../Frontend/header.php';
include 'Admin_header.php';
include '../Logical_Database/database.php';

// Initialize variables
$success = '';
$error = '';
$users = [];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check and setup database if needed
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
            case 'create_user':
                // CREATE operation
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $password = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                $role = $_POST['role'] ?? 'user';

                // Validation
                if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
                    $error = 'All required fields must be filled';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address';
                } elseif ($password !== $confirm_password) {
                    $error = 'Passwords do not match';
                } elseif (strlen($password) < 6) {
                    $error = 'Password must be at least 6 characters long';
                } elseif (!preg_match('/^[a-zA-Z\s]+$/', $first_name) || !preg_match('/^[a-zA-Z\s]+$/', $last_name)) {
                    $error = 'Name can only contain letters and spaces';
                } else {
                    try {
                        // Check if email already exists
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                        $stmt->execute([$email]);
                        
                        if ($stmt->rowCount() > 0) {
                            $error = 'Email already registered';
                        } else {
                            // Hash password and insert user
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                            
                            if ($stmt->execute([$first_name, $last_name, $email, $phone, $hashed_password, $role])) {
                                $success = 'User created successfully!';
                                // Clear form
                                $_POST = array();
                            } else {
                                $error = 'Failed to create user';
                            }
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update_user':
                // UPDATE operation
                $user_id = intval($_POST['user_id'] ?? 0);
                $first_name = trim($_POST['first_name'] ?? '');
                $last_name = trim($_POST['last_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $role = $_POST['role'] ?? 'user';

                // Validation
                if (empty($first_name) || empty($last_name) || empty($email) || $user_id <= 0) {
                    $error = 'All required fields must be filled';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address';
                } elseif (!preg_match('/^[a-zA-Z\s]+$/', $first_name) || !preg_match('/^[a-zA-Z\s]+$/', $last_name)) {
                    $error = 'Name can only contain letters and spaces';
                } else {
                    try {
                        // Check if email already exists (excluding current user)
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                        $stmt->execute([$email, $user_id]);
                        
                        if ($stmt->rowCount() > 0) {
                            $error = 'Email already registered to another user';
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ? WHERE id = ?");
                            $stmt->execute([$first_name, $last_name, $email, $phone, $role, $user_id]);
                            $success = 'User updated successfully!';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_user':
                // DELETE operation
                $user_id = intval($_POST['user_id'] ?? 0);
                
                if ($user_id == $_SESSION['user_id']) {
                    $error = 'You cannot delete your own account';
                } elseif ($user_id > 0) {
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
        }
        
        // Regenerate CSRF token after form submission
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Fetch all users
try {
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, role, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error loading users: ' . $e->getMessage();
    $users = [];
}

// Get user statistics
$total_users = count($users);
$admin_users = array_filter($users, function($user) {
    return $user['role'] === 'admin';
});
$regular_users = array_filter($users, function($user) {
    return $user['role'] === 'user';
});
?>

<style>
.admin-container {
    max-width: 1400px;
    margin: 80px auto 50px;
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

.stats-container {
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
    border-left: 4px solid #0077b6;
}

.stat-card h3 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1.1rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    color: #0077b6;
    margin: 0;
}

.stat-description {
    color: #666;
    margin: 5px 0 0 0;
    font-size: 0.9rem;
}

.form-section {
    margin-bottom: 40px;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.form-section h3 {
    color: #0077b6;
    margin-bottom: 25px;
    border-bottom: 2px solid #0077b6;
    padding-bottom: 10px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #333;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    box-sizing: border-box;
    transition: border-color 0.3s;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #0077b6;
    box-shadow: 0 0 5px rgba(0, 119, 182, 0.3);
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 1rem;
    transition: 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: #0077b6;
    color: white;
}

.btn-primary:hover {
    background: #005885;
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-success:hover {
    background: #218838;
}

.btn-warning {
    background: #ffc107;
    color: #212529;
}

.btn-warning:hover {
    background: #e0a800;
}

.btn-danger {
    background: #dc3545;
    color: white;
}

.btn-danger:hover {
    background: #c82333;
}

.btn-info {
    background: #17a2b8;
    color: white;
}

.btn-info:hover {
    background: #138496;
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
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

.users-table-container {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table th,
.users-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}

.users-table th {
    background: #0077b6;
    color: white;
    font-weight: bold;
}

.users-table tr:hover {
    background: #f8f9fa;
}

.actions-cell {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.role-badge {
    padding: 6px 12px;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
    text-transform: uppercase;
}

.role-admin {
    background: #0077b6;
    color: white;
}

.role-user {
    background: #6c757d;
    color: white;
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

.action-buttons {
    display: flex;
    gap: 10px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.no-users {
    text-align: center;
    padding: 50px;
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

.password-strength {
    margin-top: 5px;
    font-size: 0.9rem;
    height: 20px;
}

.strength-weak { color: #e74c3c; }
.strength-medium { color: #f39c12; }
.strength-strong { color: #27ae60; }

.password-match {
    margin-top: 5px;
    font-size: 0.9rem;
    height: 20px;
}

.user-email {
    font-size: 0.9rem;
    color: #666;
    word-break: break-all;
}

.search-filter {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    gap: 15px;
    align-items: center;
    flex-wrap: wrap;
}

.search-filter input,
.search-filter select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}
</style>

<div class="admin-container">
    <div class="admin-header">
        <h1>Users Management</h1>
        <p>Manage all user accounts with complete CRUD operations</p>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="stats-container">
        <div class="stat-card">
            <h3>Total Users</h3>
            <p class="stat-number"><?php echo $total_users; ?></p>
            <p class="stat-description">Registered accounts</p>
        </div>
        <div class="stat-card">
            <h3>Administrators</h3>
            <p class="stat-number"><?php echo count($admin_users); ?></p>
            <p class="stat-description">Admin privileges</p>
        </div>
        <div class="stat-card">
            <h3>Regular Users</h3>
            <p class="stat-number"><?php echo count($regular_users); ?></p>
            <p class="stat-description">Standard accounts</p>
        </div>
        <div class="stat-card">
            <h3>Latest User</h3>
            <p class="stat-number">
                <?php echo !empty($users) ? date('M j', strtotime($users[0]['created_at'])) : 'N/A'; ?>
            </p>
            <p class="stat-description">Most recent registration</p>
        </div>
    </div>

    <!-- Create User Form -->
    <div class="form-section">
        <h3>
            Add New User
            <span class="count-badge">CREATE</span>
        </h3>
        
        <form method="POST" action="" id="userForm">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="create_user" id="formAction">
            <input type="hidden" name="user_id" id="user_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required
                           pattern="[a-zA-Z\s]+" title="Only letters and spaces allowed">
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required
                           pattern="[a-zA-Z\s]+" title="Only letters and spaces allowed">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" 
                           pattern="[0-9+\-\s()]+" placeholder="+1 (555) 123-4567">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="role">User Role *</label>
                    <select id="role" name="role" required>
                        <option value="user">User</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" minlength="6" required>
                    <div id="passwordStrength" class="password-strength"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <div id="passwordMatch" class="password-match"></div>
                </div>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-plus"></i> Create User
                </button>
                <button type="reset" class="btn btn-warning" onclick="resetForm()">
                    <i class="fas fa-times"></i> Clear Form
                </button>
            </div>
        </form>
    </div>

    <!-- Users List -->
    <div class="form-section">
        <h3>
            Manage Existing Users
            <span class="count-badge"><?php echo $total_users; ?> users</span>
        </h3>

        <!-- Search and Filter -->
        <div class="search-filter">
            <input type="text" id="searchInput" placeholder="Search users by name or email..." style="flex: 1;">
            <select id="roleFilter">
                <option value="">All Roles</option>
                <option value="admin">Administrators</option>
                <option value="user">Regular Users</option>
            </select>
            <button class="btn btn-info btn-sm" onclick="clearFilters()">
                <i class="fas fa-times"></i> Clear Filters
            </button>
        </div>

        <?php if (empty($users)): ?>
            <div class="no-users">
                <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 15px; color: #0077b6;"></i>
                <h3>No Users Found</h3>
                <p>Start by adding your first user using the form above.</p>
            </div>
        <?php else: ?>
            <div class="users-table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Information</th>
                            <th>Contact</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php foreach ($users as $user): ?>
                        <tr data-role="<?php echo $user['role']; ?>" data-name="<?php echo htmlspecialchars(strtolower($user['first_name'] . ' ' . $user['last_name'])); ?>" data-email="<?php echo htmlspecialchars(strtolower($user['email'])); ?>">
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
                                <button class="btn btn-warning btn-sm" onclick="editUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['first_name']); ?>', '<?php echo addslashes($user['last_name']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo addslashes($user['phone'] ?? ''); ?>', '<?php echo $user['role']; ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                
                               
                                    <?php if (isset($_SESSION['user_id']) && $user['id'] != $_SESSION['user_id']): ?>
 -->
                                    <button class="btn btn-danger btn-sm" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                <?php else: ?>
                                    <span style="color: #666; font-size: 0.8rem; padding: 4px 8px; background: #e9ecef; border-radius: 4px;">
                                        Current User
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteModal()">&times;</span>
        <h2>Delete User</h2>
        <p>Are you sure you want to delete user: <strong id="deleteUserName"></strong>?</p>
        <p class="alert alert-error">
            <strong>⚠️ Warning:</strong> This action cannot be undone! All user data will be permanently removed.
        </p>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="user_id" id="deleteUserId">
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Delete User
                </button>
                <button type="button" class="btn btn-primary" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Form Management
function resetForm() {
    document.getElementById('userForm').reset();
    document.getElementById('user_id').value = '';
    document.getElementById('formAction').value = 'create_user';
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-plus"></i> Create User';
    clearPasswordIndicators();
}

function clearPasswordIndicators() {
    const strengthText = document.getElementById('passwordStrength');
    const matchText = document.getElementById('passwordMatch');
    if (strengthText) strengthText.textContent = '';
    if (matchText) matchText.textContent = '';
}

// User Management Functions
function editUser(id, firstName, lastName, email, phone, role) {
    document.getElementById('user_id').value = id;
    document.getElementById('first_name').value = firstName;
    document.getElementById('last_name').value = lastName;
    document.getElementById('email').value = email;
    document.getElementById('phone').value = phone;
    document.getElementById('role').value = role;
    document.getElementById('formAction').value = 'update_user';
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update User';
    
    // Make password fields optional for updates
    document.getElementById('password').required = false;
    document.getElementById('confirm_password').required = false;
    
    // Scroll to form
    document.getElementById('userForm').scrollIntoView({ behavior: 'smooth' });
}

function deleteUser(id, name) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').textContent = name;
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Password Strength Indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthText = document.getElementById('passwordStrength');
    
    let strength = '';
    let color = '';
    
    if (password.length === 0) {
        strength = '';
    } else if (password.length < 6) {
        strength = 'Weak - at least 6 characters required';
        color = 'strength-weak';
    } else if (password.length < 8) {
        strength = 'Medium';
        color = 'strength-medium';
    } else if (/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(password)) {
        strength = 'Strong';
        color = 'strength-strong';
    } else {
        strength = 'Medium - add uppercase letters and numbers for stronger password';
        color = 'strength-medium';
    }
    
    if (strengthText) {
        strengthText.textContent = strength;
        strengthText.className = 'password-strength ' + color;
    }
});

// Password Match Checker
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    const matchText = document.getElementById('passwordMatch');
    
    if (confirmPassword.length === 0) {
        matchText.textContent = '';
    } else if (password !== confirmPassword) {
        matchText.textContent = 'Passwords do not match';
        matchText.className = 'password-match strength-weak';
    } else {
        matchText.textContent = 'Passwords match';
        matchText.className = 'password-match strength-strong';
    }
});

// Search and Filter
document.getElementById('searchInput').addEventListener('input', filterUsers);
document.getElementById('roleFilter').addEventListener('change', filterUsers);

function filterUsers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const roleFilter = document.getElementById('roleFilter').value;
    const rows = document.querySelectorAll('#usersTableBody tr');
    
    rows.forEach(row => {
        const userName = row.getAttribute('data-name');
        const userEmail = row.getAttribute('data-email');
        const userRole = row.getAttribute('data-role');
        
        let showRow = true;
        
        // Search filter
        if (searchTerm && !userName.includes(searchTerm) && !userEmail.includes(searchTerm)) {
            showRow = false;
        }
        
        // Role filter
        if (roleFilter && userRole !== roleFilter) {
            showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
    });
}

function clearFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('roleFilter').value = '';
    filterUsers();
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.display = 'none';
        });
    }, 5000);
});

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('deleteModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php include '../Frontend/footer.php'; ?>