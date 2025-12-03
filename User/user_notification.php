<?php
// ================== DISPLAY ERRORS ==================
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

// ================== DB CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ================== SESSION ==================
session_start();
$user_id = $_SESSION['user_id'] ?? 1; // fallback user id for testing

// ================== FETCH ADMIN ANNOUNCEMENTS ==================
$sql = "SELECT text, created_at FROM announcements ORDER BY created_at DESC";
$result = $conn->query($sql);

$announcements = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

// ================== FETCH USER NOTIFICATIONS ==================
// Assuming this page *is* the notification page (user_notification.php)
$notif_res = $conn->prepare("SELECT * FROM user_notifications WHERE user_id=? ORDER BY created_at DESC");
$notif_res->bind_param("i", $user_id);
$notif_res->execute();
$notifications = $notif_res->get_result()->fetch_all(MYSQLI_ASSOC);

// unread count
$notif_count = 0;
foreach($notifications as $n){
    if($n['is_read'] == 0) $notif_count++;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Announcements & Notifications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ======================== DASHBOARD THEME STYLES ======================== */
body {margin:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#e6f0fa; display:flex; flex-direction:column; height:100vh;}
header {height:60px; background:#0ea5e9; color:white; display:flex; align-items:center; padding:0 20px; position:fixed; top:0; left:0; right:0; z-index:500; box-shadow:0 2px 6px rgba(0,0,0,0.2);}
header h2 {margin:0; font-size:22px;}
.menu-btn {font-size:26px;cursor:pointer;margin-right:15px;}
.sidebar {width:230px;height:100%;background:#0ea5e9;position:fixed;top:0;left:-250px;padding-top:70px;transition:.3s;z-index:600;box-shadow:2px 0 8px rgba(0,0,0,0.3);}
.sidebar.active {left:0;}
.sidebar a {display:block;padding:15px 20px;font-size:17px;border-bottom:1px solid #0284c7;color:white;text-decoration:none;transition:.2s;}
.sidebar a:hover {background:#0284c7;}
main {
    margin-top:60px;
    margin-left:0;
    flex:1;
    display:flex;
    flex-direction:column;
    padding:15px; /* Adjusted padding to be consistent */
    max-width: 900px; /* Consistent max width */
    width: 100%;
    margin: 60px auto 0; /* Center main content */
}

/* ======================== ANNOUNCEMENT STYLES ======================== */
.main-header {
    color: #0ea5e9;
    border-bottom: 2px solid #0ea5e9;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.announcement-card { 
    background: #fff; 
    padding: 15px; 
    margin-bottom: 15px; /* Consistent spacing */
    border-left: 5px solid #f97316; /* Orange accent for attention */
    border-radius: 8px; /* Rounded corners */
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    transition: transform 0.2s;
}
.announcement-card:hover {
    transform: translateY(-2px);
}
.announcement-text {
    font-size: 16px;
    line-height: 1.5;
    color: #333;
    margin-bottom: 10px;
}
.announcement-time { 
    font-size: 0.85em; 
    color: #6b7280; /* Gray-ish color */
    margin-top: 5px; 
    display: block;
    border-top: 1px dashed #eee;
    padding-top: 5px;
}

/* ======================== NO CONTENT STYLE ======================== */
.no-announcements {
    padding: 30px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    text-align: center;
    color: #666;
}
</style>
</head>
<body>

<header>
    <div class="menu-btn" onclick="toggleMenu()">☰</div>
    <h2><i class="fas fa-bullhorn"></i> Admin Announcements</h2>
</header>

<div class="sidebar" id="sidebar">
    <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="user_notification.php" style="background:#0284c7;"><i class="fas fa-bell"></i> Announcements (<?= $notif_count ?>)</a>
    <a href="user_feedback.php"><i class="fas fa-star"></i> Feedback</a>
    <a href="account.php"><i class="fas fa-user-circle"></i> Account</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a>
</div>

<main>
    <h2 class="main-header"><i class="fas fa-scroll"></i> Latest News and Updates</h2>

    <?php if(!empty($announcements)): ?>
        <?php foreach($announcements as $ann): ?>
            <div class="announcement-card">
                <p class="announcement-text"><?= nl2br(htmlspecialchars($ann['text'])) ?></p>
                <span class="announcement-time"><i class="far fa-clock"></i> Published: <?= date("M d, Y | h:i A", strtotime($ann['created_at'])) ?></span>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-announcements">
            <i class="fas fa-info-circle fa-2x" style="color:#0ea5e9; margin-bottom: 10px;"></i>
            <p>No announcements from the administrator at the moment. Please check back later for updates.</p>
        </div>
    <?php endif; ?>
</main>

<script>
function toggleMenu(){
    const sb = document.getElementById("sidebar");
    sb.classList.toggle("active");
    // Simple overlay logic if needed, but not necessary if only using CSS transition for sidebar.
}
</script>

</body>
</html>