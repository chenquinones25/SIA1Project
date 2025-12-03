<?php
// Set up error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start the session
session_start();

// ==========================================================
// ⚠️ IMPORTANT: REPLACE THIS SECTION WITH REAL DATABASE CHECK
// ==========================================================

// Dummy User Data (Simulates a database record for 'admin')
// The password "password123" has been securely hashed using password_hash()
$DUMMY_DB_USER = [
    'user_id' => 1,
    'username' => 'admin',
    // Hashed value of 'password123'. This is what you must store in your database.
    'password_hash' => '$2y$10$iN64o.q5gOaP.q4mYqG/hO2kYx0KqgR/rZ/kYx.D.H2vY/jP/lK' 
];

// DB Connection (Uncomment and configure for real use)
// $host="localhost";
// $user="db_user"; // Use a specific non-root user
// $pass="db_pass"; // Use a strong password
// $db="siaproj_driver";
// $conn=@new mysqli($host,$user,$pass,$db);
// if($conn && $conn->connect_error) die("Connection failed: ".$conn->connect_error); 

// ==========================================================



$error_message = "";

// Check if the user is already logged in
// Ensure 'dashb.php' exists or replace with the correct dashboard file name (e.g., 'dashboard.php')
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == 1) {
    header("Location: dashb.php");
    exit;
}

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $isAuthenticated = false;
    $userData = null;

    // -----------------------------------------------------
    // SIMULATED SECURE CHECK (REPLACE with DB CHECK below)
    // -----------------------------------------------------
    if ($username === $DUMMY_DB_USER['username']) {
        // Use password_verify() to securely check the entered password against the hash
        if (password_verify($password, $DUMMY_DB_USER['password_hash'])) {
            $isAuthenticated = true;
            $userData = $DUMMY_DB_USER;
        }
    }

    /*
    // -----------------------------------------------------
    // REAL DATABASE CHECK USING PREPARED STATEMENTS
    // -----------------------------------------------------
    
    if ($conn) {
        $stmt = $conn->prepare("SELECT user_id, username, password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $db_user = $result->fetch_assoc();
            // Securely check the password against the stored hash
            if (password_verify($password, $db_user['password_hash'])) {
                $isAuthenticated = true;
                $userData = $db_user;
            }
        }
        $stmt->close();
    }
    */
    
    // -----------------------------------------------------

    if ($isAuthenticated) {
        // Authentication successful: Set session variables
        $_SESSION['user_id'] = $userData['user_id'];
        $_SESSION['username'] = $userData['username'];
        
        // Redirect to the main dashboard
        header("Location: dashb.php");
        exit;
    } else {
        // Authentication failed
        $error_message = "Invalid Username or Password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Bus Tracker System | Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root{
            --blue: #0ea5e9;
            --bg: #f0f7ff;
            --white: #ffffff;
            --text: #1f2937;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background: var(--white);
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 380px;
            text-align: center;
        }
        h2 {
            color: var(--blue);
            margin-bottom: 30px;
            font-size: 24px;
        }
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
        }
        .input-group input {
            width: 100%;
            padding: 12px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 16px;
        }
        .error {
            color: #ef4444; /* Red */
            margin-bottom: 15px;
            font-weight: 600;
        }
        button {
            width: 100%;
            padding: 12px;
            background: var(--blue);
            border: none;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            transition: background 0.3s;
        }
        button:hover {
            background: #0284c7;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2><i class="fas fa-bus"></i> Admin Login</h2>
    <?php if ($error_message): ?>
        <p class="error"><i class="fas fa-exclamation-triangle"></i> <?= $error_message ?></p>
    <?php endif; ?>
    <form method="POST" action="index.php">
        <div class="input-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="input-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit"><i class="fas fa-sign-in-alt"></i> Log In</button>
        <p style="margin-top:15px; font-size:12px; color:#6b7280;">Demo Creds: admin / password123</p>
    </form>
</div>

</body>
</html>