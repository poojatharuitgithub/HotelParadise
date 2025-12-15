
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        background: #5a64664b; /* light gray background */
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .container {
        display: flex;
        width: 80%;
        max-width: 1000px;
        height: 600px;
        background-color: #f5f5f5; /* lighter gray */
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 15px 30px rgba(39, 37, 37, 0.2);
    }

    .welcome-section {
        flex: 1;
        background-color: #0077b6; /* medium gray */
        color: #fff;
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .welcome-section h1 {
        font-size: 2.5rem;
        margin-bottom: 20px;
    }

    .welcome-section p {
        font-size: 1.1rem;
        line-height: 1.6;
    }

    .login-section {
        flex: 1;
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .login-section h2 {
        color: #0c0b0bff;
        margin-bottom: 30px;
        text-align: center;
        font-size: 2rem;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #3a3434ff;
        font-weight: 500;
    }

    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #c48f8fff;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s;
    }

    .form-group input:focus {
        border-color: #1c1f2096;
        box-shadow: 0 0 0 2px rgba(100, 100, 100, 0.2);
        outline: none;
    }

    .btn {
        background-color: #768199ff; /* dark gray button */
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 8px;
        font-size: 1rem;
        cursor: pointer;
        width: 100%;
        margin-top: 10px;
        transition: all 0.3s;
        text-decoration: none;
    }
    .btn1 {
        background-color: #be0f0fcc; /* dark gray button */
        color: white;
        border: none;
        padding: 12px 20px;
        display:flex;
        align-items: center;  
        text-decoration: none;
        margin:10px;
        border-radius: 8px;
        font-size: 1rem;
        cursor: pointer;
        margin-top: 18px;
        transition: all 0.3s;
    }
    .btn1:hover {
        background-color: #947a7bff;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .btn:hover {
        background-color: #14208fff;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .error-message {
        color: #b21f1f;
        text-align: center;
        margin-top: 15px;
        font-weight: 500;
        display: none;
    }

    .admin-panel {
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 40px;
        background-color: #ddd; /* panel gray */
        border-radius: 15px;
    }

    .logout-btn {
        background-color: #5e7686ff;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 1rem;
        cursor: pointer;
        margin-top: 20px;
    }

    .logout-btn:hover {
        background-color: #749fbbff;
    }

    .view-data-link {
        display: inline-block;
        background-color: #635151ff;
        color: white;
        padding: 12px 25px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s;
        margin-top: 10px;
    }

    .view-data-link:hover {
        background-color: #332c2cff;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    @media (max-width: 768px) {
        .container {
            flex-direction: column;
            height: auto;
            width: 90%;
        }

        .welcome-section, .login-section {
            padding: 30px;
        }
    }
</style>
</head>
<body>
    
<div class="container">
    <div class="welcome-section">
        <h1>Admin Portal</h1>
        <p>Welcome to the secure admin portal. Please log in with your credentials to access the administrative functions and view data.</p>
        <p>For security reasons, please ensure you log out after completing your tasks.</p>
    </div>

    <div class="login-section" id="loginSection">
        <h2>Admin Login</h2>
        <form id="loginForm">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" placeholder="Enter admin email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" placeholder="Enter admin password" required>
            </div>
            <button type="submit" class="btn">Login</button>
            <div class="error-message" id="errorMessage">Invalid email or password. Please try again.</div>
           <div>
            <button> <a class="btn1" href="../Frontend/index.php"> logout</a></button>
           </div>
        </form>
    </div>

    <div class="admin-panel" id="adminPanel">
        <h2>Welcome, Admin!</h2>
        <p>You have successfully logged in to the admin panel.</p>
        <a href="view_data.php" class="view-data-link">View Data</a>
        <a href="admin_rooms.php" class="view-data-link">Manage Rooms</a>
        <a href="crud.php" class="view-data-link">Manage Bookings</a>
        <a href="userCrude.php" class="view-data-link">Manage Users</a>
        <button id="logoutBtn" class="logout-btn">Logout</button>
    </div>
</div>

<script>
const ADMIN_EMAIL = "admin@example.com";
const ADMIN_PASSWORD = "admin123";

const loginForm = document.getElementById('loginForm');
const loginSection = document.getElementById('loginSection');
const adminPanel = document.getElementById('adminPanel');
const errorMessage = document.getElementById('errorMessage');
const logoutBtn = document.getElementById('logoutBtn');

window.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('adminLoggedIn') === 'true') {
        showAdminPanel();
    }
});

loginForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    if (email === ADMIN_EMAIL && password === ADMIN_PASSWORD) {
        localStorage.setItem('adminLoggedIn', 'true');
        showAdminPanel();
    } else {
        errorMessage.style.display = 'block';
        setTimeout(() => { errorMessage.style.display = 'none'; }, 3000);
    }
});

logoutBtn.addEventListener('click', () => {
    localStorage.removeItem('adminLoggedIn');
    showLoginForm();
});

function showAdminPanel() {
    loginSection.style.display = 'none';
    adminPanel.style.display = 'flex';
}

function showLoginForm() {
    loginSection.style.display = 'flex';
    adminPanel.style.display = 'none';
    loginForm.reset();
}
</script>
</body>
</html>
