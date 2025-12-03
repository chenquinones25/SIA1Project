<?php
session_start();

// ===== DATABASE CONNECTION =====
$host = "localhost";
$user = "root";  // change if needed
$pass = "";      // your MySQL password
$dbname = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $dbname);
if($conn->connect_error){
    die("Connection failed: ".$conn->connect_error);
}

$message = "";

// ===== HANDLE FORM SUBMISSION =====
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $stmt->store_result();

    if($stmt->num_rows > 0){
        $message = "Email is already registered.";
    } else {
        // Hash password
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (email, password, created_at) VALUES (?,?,NOW())");
        $stmt->bind_param("ss",$email, $hashed_pass);

        if($stmt->execute()){
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['user_email'] = $email;
            header("Location: user_dashboard.php");
            exit();
        } else {
            $message = "Failed to create account. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account</title>

<style>
body{
    margin:0; font-family:Arial, sans-serif;
    background:#eef2ff; display:flex; justify-content:center; align-items:center;
    height:100vh;
}
.container{
    background:white; width:420px; padding:30px; border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.15);
}
h2{text-align:center; margin-top:0; margin-bottom:25px;}
label{font-size:14px; font-weight:bold; display:block; margin-bottom:6px;}
input{width:100%; padding:12px; border:1px solid #cbd5e1; border-radius:8px; margin-bottom:18px; font-size:14px;}
button{width:100%; padding:12px; background:#2563eb; border:none; color:white; font-size:15px; border-radius:8px; cursor:pointer; margin-top:5px;}
button:hover{background:#1d4ed8;}
.forgot{text-align:right; margin-top:-12px; margin-bottom:15px;}
.forgot a{font-size:13px; color:#2563eb; text-decoration:none;}
.login-link{text-align:center; margin-top:15px;}
.login-link a{color:#2563eb; text-decoration:none; font-weight:bold;}
.message{color:red; text-align:center; margin-bottom:12px; font-weight:bold;}
</style>

</head>
<body>
<div class="container">
    <h2>Create Account</h2>

    <?php if($message!=""): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="Enter your email" required>

        <label>Username</label>
        <input type="text" name="username" placeholder="Enter username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter password" required>

        <div class="forgot">
            <a href="forgot_password.php">Forgot Password?</a>
        </div>

        <button type="submit">Create Account</button>

        <div class="login-link">
            Already have an account? <a href="loginform.php">Log In</a>
        </div>
    </form>
</div>
</body>
</html>
