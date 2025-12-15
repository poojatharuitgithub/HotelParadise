<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = "Admin - Rooms Management";
include 'Admin_header.php';
include '../Logical_Database/database.php';

//Check if user is logged in as admin
// if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
//     header('Location: login.php');
//     exit();
// }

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
        $action = $_POST['action'];
        
        switch ($action) {
            case 'create_room':
                // CREATE operation
                $name = trim($_POST['name']);
                $type = trim($_POST['type']);
                $description = trim($_POST['description']);
                $price = floatval($_POST['price']);
                $capacity = intval($_POST['capacity']);
                $size = trim($_POST['size']);
                $available = isset($_POST['available']) ? 1 : 0;
                
                // Validation
                if (empty($name) || empty($type) || empty($description) || $price <= 0) {
                    $error = 'All required fields must be filled with valid data';
                } else {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO rooms (name, type, description, price, capacity, size, available, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                        
                        if ($stmt->execute([$name, $type, $description, $price, $capacity, $size, $available])) {
                            $success = 'Room created successfully!';
                        } else {
                            $error = 'Failed to create room';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update_room':
                // UPDATE operation
                $room_id = intval($_POST['room_id']);
                $name = trim($_POST['name']);
                $type = trim($_POST['type']);
                $description = trim($_POST['description']);
                $price = floatval($_POST['price']);
                $capacity = intval($_POST['capacity']);
                $size = trim($_POST['size']);
                $available = isset($_POST['available']) ? 1 : 0;
                
                // Validation
                if (empty($name) || empty($type) || empty($description) || $price <= 0) {
                    $error = 'All required fields must be filled with valid data';
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE rooms SET name = ?, type = ?, description = ?, price = ?, capacity = ?, size = ?, available = ? WHERE id = ?");
                        
                        if ($stmt->execute([$name, $type, $description, $price, $capacity, $size, $available, $room_id])) {
                            $success = 'Room updated successfully!';
                        } else {
                            $error = 'Failed to update room';
                        }
                    } catch (PDOException $e) {
                        $error = 'Database error: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete_room':
                // DELETE operation
                $room_id = intval($_POST['room_id']);
                
                try {
                    // Check if room has active bookings
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('confirmed', 'pending')");
                    $stmt->execute([$room_id]);
                    $active_bookings = $stmt->fetchColumn();
                    
                    if ($active_bookings > 0) {
                        $error = 'Cannot delete room with active bookings';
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
                break;
                
            case 'toggle_availability':
                // UPDATE availability
                $room_id = intval($_POST['room_id']);
                $available = intval($_POST['available']);
                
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
                break;
        }
        
        // Regenerate CSRF token after form submission
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Fetch all rooms
try {
    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY created_at DESC");
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error loading rooms: ' . $e->getMessage();
    $rooms = [];
}

// Fetch room types for filter
$room_types = [];
if (!empty($rooms)) {
    $room_types = array_unique(array_column($rooms, 'type'));
}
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

.admin-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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

.btn-sm {
    padding: 8px 16px;
    font-size: 0.9rem;
}

.filter-section {
    display: flex;
    gap: 15px;
    align-items: center;
}

.filter-section select, .filter-section input {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.rooms-table-container {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.rooms-table {
    width: 100%;
    border-collapse: collapse;
}

.rooms-table th,
.rooms-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.rooms-table th {
    background: #f8f9fa;
    font-weight: bold;
    color: #333;
}

.rooms-table tr:hover {
    background: #f8f9fa;
}

.status-available {
    color: #28a745;
    font-weight: bold;
}

.status-unavailable {
    color: #dc3545;
    font-weight: bold;
}

.actions-cell {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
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
    max-width: 600px;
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
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
    box-sizing: border-box;
}

.form-group textarea {
    height: 100px;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #0077b6;
}

.form-row {
    display: flex;
    gap: 15px;
}

.form-row .form-group {
    flex: 1;
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.checkbox-group input[type="checkbox"] {
    width: auto;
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

.price {
    font-weight: bold;
    color: #0077b6;
}

.room-type-badge {
    background: #0077b6;
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
}
</style>

<div class="admin-container">
    <div class="admin-header">
        <h1> Rooms Management</h1>
        <p>Manage hotel rooms, availability, and pricing</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="admin-actions">
        <button class="btn btn-primary" onclick="openCreateModal()">
            <i class="fas fa-plus"></i> Add New Room
        </button>
        
        <div class="filter-section">
            <select id="typeFilter" onchange="filterRooms()">
                <option value="">All Types</option>
                <?php foreach ($room_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars($type); ?></option>
                <?php endforeach; ?>
            </select>
            
            <select id="availabilityFilter" onchange="filterRooms()">
                <option value="">All Status</option>
                <option value="available">Available</option>
                <option value="unavailable">Unavailable</option>
            </select>
        </div>
    </div>

    <?php if (empty($rooms)): ?>
        <div class="no-rooms">
            <i class="fas fa-bed"></i>
            <h2>No Rooms Found</h2>
            <p>Get started by adding your first room to the system.</p>
            <button class="btn btn-primary" onclick="openCreateModal()">
                <i class="fas fa-plus"></i> Add First Room
            </button>
        </div>
    <?php else: ?>
        <div class="rooms-table-container">
            <table class="rooms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Room Name</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Capacity</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="roomsTableBody">
                    <?php foreach ($rooms as $room): ?>
                    <tr data-type="<?php echo htmlspecialchars($room['type']); ?>" data-available="<?php echo $room['available']; ?>">
                        <td><?php echo $room['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($room['name']); ?></strong>
                            <?php if ($room['description']): ?>
                                <br><small style="color: #666;"><?php echo htmlspecialchars(substr($room['description'], 0, 50)); ?>...</small>
                            <?php endif; ?>
                        </td>
                        <td><span class="room-type-badge"><?php echo htmlspecialchars($room['type']); ?></span></td>
                        <td class="price">$<?php echo number_format($room['price'], 2); ?></td>
                        <td><?php echo $room['capacity']; ?> guests</td>
                        <td><?php echo htmlspecialchars($room['size']); ?></td>
                        <td>
                            <?php if ($room['available']): ?>
                                <span class="status-available">Available</span>
                            <?php else: ?>
                                <span class="status-unavailable">Unavailable</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($room['created_at'])); ?></td>
                        <td class="actions-cell">
                            <button class="btn btn-warning btn-sm" onclick="openEditModal(<?php echo $room['id']; ?>, '<?php echo addslashes($room['name']); ?>', '<?php echo addslashes($room['type']); ?>', '<?php echo addslashes($room['description']); ?>', <?php echo $room['price']; ?>, <?php echo $room['capacity']; ?>, '<?php echo addslashes($room['size']); ?>', <?php echo $room['available']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            
                            <?php if ($room['available']): ?>
                                <button class="btn btn-warning btn-sm" onclick="toggleAvailability(<?php echo $room['id']; ?>, 0)">
                                    <i class="fas fa-times"></i> Make Unavailable
                                </button>
                            <?php else: ?>
                                <button class="btn btn-success btn-sm" onclick="toggleAvailability(<?php echo $room['id']; ?>, 1)">
                                    <i class="fas fa-check"></i> Make Available
                                </button>
                            <?php endif; ?>
                            
                            <button class="btn btn-danger btn-sm" onclick="openDeleteModal(<?php echo $room['id']; ?>, '<?php echo addslashes($room['name']); ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Create Room Modal -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeCreateModal()">&times;</span>
        <h2>Add New Room</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="create_room">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="create_name">Room Name *</label>
                    <input type="text" id="create_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="create_type">Room Type *</label>
                    <select id="create_type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                        <option value="Executive">Executive</option>
                        <option value="Presidential">Presidential</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="create_description">Description *</label>
                <textarea id="create_description" name="description" required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="create_price">Price per Night ($) *</label>
                    <input type="number" id="create_price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="create_capacity">Capacity (Guests) *</label>
                    <input type="number" id="create_capacity" name="capacity" min="1" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="create_size">Room Size (sq ft)</label>
                <input type="text" id="create_size" name="size" placeholder="e.g., 300 sq ft">
            </div>
            
            <div class="form-group checkbox-group">
                <input type="checkbox" id="create_available" name="available" checked>
                <label for="create_available">Available for booking</label>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Create Room</button>
                <button type="button" class="btn" onclick="closeCreateModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Room Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditModal()">&times;</span>
        <h2>Edit Room</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="update_room">
            <input type="hidden" name="room_id" id="edit_room_id">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_name">Room Name *</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_type">Room Type *</label>
                    <select id="edit_type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                        <option value="Executive">Executive</option>
                        <option value="Presidential">Presidential</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="edit_description">Description *</label>
                <textarea id="edit_description" name="description" required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_price">Price per Night ($) *</label>
                    <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="edit_capacity">Capacity (Guests) *</label>
                    <input type="number" id="edit_capacity" name="capacity" min="1" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="edit_size">Room Size (sq ft)</label>
                <input type="text" id="edit_size" name="size" placeholder="e.g., 300 sq ft">
            </div>
            
            <div class="form-group checkbox-group">
                <input type="checkbox" id="edit_available" name="available">
                <label for="edit_available">Available for booking</label>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Update Room</button>
                <button type="button" class="btn" onclick="closeEditModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Room Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteModal()">&times;</span>
        <h2>Delete Room</h2>
        <p>Are you sure you want to delete the room: <strong id="delete_room_name"></strong>?</p>
        <p class="alert alert-error"><strong>Warning:</strong> This action cannot be undone!</p>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" value="delete_room">
            <input type="hidden" name="room_id" id="delete_room_id">
            
            <div class="form-group">
                <button type="submit" class="btn btn-danger">Delete Room</button>
                <button type="button" class="btn" onclick="closeDeleteModal()" style="background: #6c757d; color: white;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functions
function openCreateModal() {
    document.getElementById('createModal').style.display = 'block';
}

function closeCreateModal() {
    document.getElementById('createModal').style.display = 'none';
}

function openEditModal(id, name, type, description, price, capacity, size, available) {
    document.getElementById('edit_room_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_type').value = type;
    document.getElementById('edit_description').value = description;
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_capacity').value = capacity;
    document.getElementById('edit_size').value = size;
    document.getElementById('edit_available').checked = available == 1;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function openDeleteModal(id, name) {
    document.getElementById('delete_room_id').value = id;
    document.getElementById('delete_room_name').textContent = name;
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

function toggleAvailability(roomId, available) {
    if (confirm('Are you sure you want to change the availability status?')) {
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
        action.value = 'toggle_availability';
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

function filterRooms() {
    const typeFilter = document.getElementById('typeFilter').value;
    const availabilityFilter = document.getElementById('availabilityFilter').value;
    const rows = document.querySelectorAll('#roomsTableBody tr');
    
    rows.forEach(row => {
        const roomType = row.getAttribute('data-type');
        const roomAvailable = row.getAttribute('data-available');
        
        let showRow = true;
        
        if (typeFilter && roomType !== typeFilter) {
            showRow = false;
        }
        
        if (availabilityFilter) {
            if (availabilityFilter === 'available' && roomAvailable !== '1') {
                showRow = false;
            } else if (availabilityFilter === 'unavailable' && roomAvailable !== '0') {
                showRow = false;
            }
        }
        
        row.style.display = showRow ? '' : 'none';
    });
}

// Close modals when clicking outside
window.onclick = function(event) {
    const modals = ['createModal', 'editModal', 'deleteModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
}
</script>

<?php include '../Frontend/footer.php'; ?>