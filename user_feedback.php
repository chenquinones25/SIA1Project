<?php
session_start();
// Assuming you are running this in an environment where session['user_id'] is set.
$user_id = $_SESSION['user_id'] ?? 1;
// Fetch user_name from session or use a default
$user_name = $_SESSION['user_name'] ?? "User_" . $user_id;

// ================== DB CONNECTION ==================
$host="localhost";
$user="root";
$pass="";
$db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Error: " . $conn->connect_error);


// Save feedback
if (isset($_POST['submit_feedback'])) {
    $rating = $_POST['rating'];
    $comment = $_POST['comment'];
    $stmt = $conn->prepare("INSERT INTO feedback (user_name, rating, comment) VALUES (?, ?, ?)");
    // Added 'i' for integer type for rating, assuming rating column is INT
    $stmt->bind_param("sis", $user_name, $rating, $comment); 
    $stmt->execute();
    $stmt->close();
    // Optional: Add a success message/redirect here
    // header("Location: user_feedback.php?status=success");
}

// Fetch user's feedback history
$feedback_history = [];
$res = $conn->query("SELECT * FROM feedback WHERE user_name='$user_name' ORDER BY id DESC");
while ($row = $res->fetch_assoc()) {
    $feedback_history[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Feedback</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* ======================== DASHBOARD THEME STYLES ======================== */
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e6f0fa; /* Light blue background */
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Topbar/Header */
        header {
            height: 60px;
            background: #0ea5e9; /* Primary Blue */
            color: white;
            display: flex;
            align-items: center;
            padding: 0 20px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }
        header h2 {margin: 0; font-size: 22px;}
        .menu-btn {font-size: 26px; cursor: pointer; margin-right: 15px; user-select: none;}

        /* Sidebar */
        .sidebar {
            height: 100%;
            width: 0;
            position: fixed;
            top: 0;
            left: 0;
            background: #0ea5e9; /* Primary Blue */
            overflow-x: hidden;
            transition: 0.4s;
            padding-top: 60px;
            z-index: 999;
            box-shadow: 2px 0 8px rgba(0,0,0,0.3);
        }
        .sidebar.active {width: 230px;}
        .sidebar a {
            padding: 15px 20px;
            font-size: 17px;
            border-bottom: 1px solid #0284c7; /* Darker blue separator */
            color: white;
            display: block;
            text-decoration: none;
            transition: 0.3s;
        }
        .sidebar a:hover {
            background: #0284c7;
        }
        
        /* Overlay */
        .overlay {
            position: fixed;
            display: none;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background: rgba(0,0,0,0.3);
            z-index: 998;
        }

        /* Main Content */
        .container {
            padding: 80px 15px 15px 15px; /* Adjust padding for fixed header */
            flex: 1;
            max-width: 900px; /* Max width for better desktop reading */
            width: 100%;
            margin: 0 auto;
        }

        /* Cards */
        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px; /* Reduced margin */
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); /* Clearer shadow */
        }
        .card h3 {
            color: #0ea5e9; /* Blue header */
            border-bottom: 2px solid #e6f0fa;
            padding-bottom: 10px;
            margin-top: 0;
        }

        /* Form Elements */
        textarea, select {
            width: 100%;
            padding: 12px;
            margin-top: 5px;
            margin-bottom: 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        textarea:focus, select:focus {
            border-color: #0ea5e9;
            outline: none;
            box-shadow: 0 0 5px rgba(14, 165, 233, 0.5);
        }
        label {
            font-weight: 600;
            color: #333;
        }

        /* Button */
        button[type="submit"] {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background: #16a34a; /* Green success color */
            color: white;
            font-weight: bold;
            font-size: 16px;
            transition: background 0.2s;
        }
        button[type="submit"]:hover {
            background: #15803d;
        }

        /* Feedback History Items */
        .feedback-item {
            background: #f8faff; /* Very light blue background */
            padding: 15px;
            margin-top: 10px;
            border-radius: 8px;
            border-left: 5px solid #0ea5e9; /* Blue accent bar */
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .feedback-item strong {
            color: #1e40af;
            display: block;
            margin-bottom: 5px;
        }
        .feedback-item small {
            color: #666;
            display: block;
            margin-top: 8px;
            font-size: 12px;
        }
    </style>
</head>
<body>

<header>
    <span class="menu-btn" onclick="toggleMenu()">☰</span>
    <h2><i class="fas fa-star"></i> User Feedback</h2>
</header>

<div id="sidebar" class="sidebar">
    <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="user_notification.php"><i class="fas fa-bell"></i> Notifications</a>
    <a href="user_feedback.php"><i class="fas fa-star"></i> Feedback</a>
    <a href="account.php"><i class="fas fa-user-circle"></i> Account</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a>
</div>

<div id="overlay" class="overlay" onclick="toggleMenu()"></div>

<div class="container">

    <div class="card">
        <h3><i class="fas fa-pen-fancy"></i> Submit Feedback</h3>
        <form method="POST">
            <label for="rating">Rating:</label><br>
            <select name="rating" id="rating" required>
                <option value="5">⭐⭐⭐⭐⭐ (5 - Excellent)</option>
                <option value="4">⭐⭐⭐⭐ (4 - Good)</option>
                <option value="3">⭐⭐⭐ (3 - Neutral)</option>
                <option value="2">⭐⭐ (2 - Poor)</option>
                <option value="1">⭐ (1 - Very Poor)</option>
            </select><br>

            <label for="comment">Comment:</label><br>
            <textarea name="comment" id="comment" placeholder="Tell us what you think..." required></textarea><br>

            <button type="submit" name="submit_feedback"><i class="fas fa-check-circle"></i> Submit Feedback</button>
        </form>
    </div>
    
    <div class="card">
        <h3><i class="fas fa-history"></i> Your Submitted Feedback History</h3>

        <?php if (!empty($feedback_history)): ?>
            <?php foreach ($feedback_history as $row): ?>
            <div class='feedback-item'>
                <strong>Rating: 
                    <?php 
                    $stars = str_repeat('⭐', (int)$row['rating']);
                    echo "$stars ({$row['rating']})";
                    ?>
                </strong>
                <p><?php echo htmlspecialchars($row['comment']); ?></p>
                <small>Submitted on: <?php echo $row['created_at']; ?></small>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #666;">You have not submitted any feedback yet.</p>
        <?php endif; ?>
    </div>

</div>

<script>
function toggleMenu() {
    const sb = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");
    if (sb.style.width === "230px") { // Changed from 250px to 230px width
        sb.style.width = "0";
        overlay.style.display = "none";
    } else {
        sb.style.width = "230px";
        overlay.style.display = "block";
    }
}
</script>

</body>
</html>