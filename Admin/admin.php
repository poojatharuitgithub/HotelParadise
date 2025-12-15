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
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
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
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }
        
        .welcome-section {
            flex: 1;
            background: linear-gradient(135deg, #1a2a6c, #645555ff);
            color: white;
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
            color: #1a2a6c;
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
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            border-color: #4e515fff;
            box-shadow: 0 0 0 2px rgba(26, 42, 108, 0.2);
            outline: none;
        }
        
        .btn {
            background: linear-gradient(to right, #1a2a6c, #7c6363ff);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            margin-top: 10px;
        }
        
        .btn:hover {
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
        
        .success-message {
            color: #2e8b57;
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
        }
        
        .admin-panel h2 {
            color: #4f62adff;
            margin-bottom: 20px;
        }
        
        .admin-panel p {
            margin-bottom: 30px;
            color: #4547b1ff;
        }
        
        .logout-btn {
            background: #b21f1f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .view-data-link {
            display: inline-block;
            background: #1a2a6c;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .view-data-link:hover {
            background: #0d1a4a;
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
                
                <div class="error-message" id="errorMessage">
                    Invalid email or password. Please try again.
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
        // Fixed admin credentials
        const ADMIN_EMAIL = "admin@example.com";
        const ADMIN_PASSWORD = "admin123";
        
        // DOM elements
        const loginForm = document.getElementById('loginForm');
        const loginSection = document.getElementById('loginSection');
        const adminPanel = document.getElementById('adminPanel');
        const errorMessage = document.getElementById('errorMessage');
        const logoutBtn = document.getElementById('logoutBtn');
        
        // Check if user is already logged in
        window.addEventListener('DOMContentLoaded', () => {
            const isLoggedIn = localStorage.getItem('adminLoggedIn');
            if (isLoggedIn === 'true') {
                showAdminPanel();
            }
        });
        
        // Handle login form submission
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (email === ADMIN_EMAIL && password === ADMIN_PASSWORD) {
                // Successful login
                localStorage.setItem('adminLoggedIn', 'true');
                showAdminPanel();
            } else {
                // Failed login
                errorMessage.style.display = 'block';
                setTimeout(() => {
                    errorMessage.style.display = 'none';
                }, 3000);
            }
        });
        
        // Handle logout
        logoutBtn.addEventListener('click', () => {
            localStorage.removeItem('adminLoggedIn');
            showLoginForm();
        });
        
        // Show admin panel after successful login
        function showAdminPanel() {
            loginSection.style.display = 'none';
            adminPanel.style.display = 'flex';
        }
        
        // Show login form
        function showLoginForm() {
            loginSection.style.display = 'flex';
            adminPanel.style.display = 'none';
            loginForm.reset();
        }
    </script>
</body>
</html>