<!-- <?php session_start(); ?> -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paradise Hotel - <?php echo $pageTitle ?? 'Welcome'; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Poppins", sans-serif; background: #f5f6fa; color: #333; padding-top: 70px; }
        header { position: fixed; top: 0; left: 0; width: 100%; background-color: #0077b6; z-index: 1000; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
        .navbar { display: flex; align-items: center; justify-content: space-between; padding: 15px 40px; color: white; }
        .logo { font-size: 1.3rem; font-weight: bold; }
        .nav-links { list-style: none; display: flex; gap: 25px; }
        .nav-links a { text-decoration: none; color: white; font-weight: 500; transition: 0.3s; padding: 5px 10px; border-radius: 4px; }
        .nav-links a:hover, .nav-links a.active { background-color: rgba(255,255,255,0.2); }
        .menu-icon { display: none; font-size: 1.8rem; cursor: pointer; }
        @media (max-width: 768px) {
            .navbar { padding: 15px 20px; }
            .menu-icon { display: block; }
            .nav-links { display: none; position: absolute; top: 60px; left: 0; background: #0077b6; width: 100%; flex-direction: column; text-align: center; padding: 10px 0; }
            .nav-links.show { display: flex; }
            .nav-links li { padding: 12px 0; border-top: 1px solid rgba(255,255,255,0.2); }
        }
    </style>
</head>
<body>
    <header>
        <div class="navbar">
            <div class="logo"> Paradise Hotel</div>
            <div class="menu-icon" onclick="toggleMenu()">☰</div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Home</a></li>
                <li><a href="about.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>">About Us</a></li>
                <li><a href="contact.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">Contact</a></li>
                <li><a href="login.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">Login</a></li>
                <li><a href="register.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">Register</a></li>
                <!-- <li><a href="../Admin/admin.php" class="<?php echo basename($_SERVER['PHP_SELF']) == '..Admin/admin.php' ? 'active' : ''; ?>">Admin</a></li> -->
                <!-- <li><a href="room_created.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'room_created.php' ? 'active' : ''; ?>">Book Rooms</a></li> -->
                <li><a href="../Admin/admin_login.php" class="<?php echo basename($_SERVER['PHP_SELF']) == '..Admin/admin_login.php' ? 'active' : ''; ?>">Admin login</a></li>
                <a href="view_user.php">view</a>
                <a href="rooms.php">Rooms</a>
                <?php if (isset($_SESSION['user_id'])): ?>
    <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a></li>
<?php endif; ?>
            </ul>

                       
        </div>
    </header>
    <script>function toggleMenu(){document.getElementById("navLinks").classList.toggle("show");}</script>