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
        .iconic { font-size: 1.8rem; corsor: pointer;}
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
            <a  class="iconic" href="admin_login.php">⏪</a>
            <div class="menu-icon" onclick="toggleMenu()">☰</div>
            <ul class="nav-links" id="navLinks">
                <li><a href="view_data.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'view_data.php' ? 'active' : ''; ?>">view data</a></li>
                <li><a href="admin_rooms.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin_rooms.php' ? 'active' : ''; ?>">Rooms</a></li>
                <li><a href="crud.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'crud.php' ? 'active' : ''; ?>">Manage Bookings</a></li>
                <li><a href="userCrude.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'userCrude.php' ? 'active' : ''; ?>">Manage user</a></li>
                
            </ul>

                       
        </div>
    </header>
    <script>function toggleMenu(){document.getElementById("navLinks").classList.toggle("show");}</script>