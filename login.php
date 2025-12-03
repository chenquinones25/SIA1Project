<?php
session_start();

// ================== DATABASE CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ================== LOGIN HANDLING ==================
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Check user in database
    $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Assuming password is stored hashed with password_hash()
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'] ?? 'user'; // optional role
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "Email not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log In</title>

<style>
    body { margin:0; padding:0; font-family:Arial,sans-serif; background:#eef2ff; display:flex; justify-content:center; align-items:center; height:100vh; }
    .container { background:white; width:420px; padding:30px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.15); }
    h2 { margin-top:0; text-align:center; }
    label { font-weight:bold; font-size:14px; display:block; margin-bottom:6px; }
    input { width:100%; padding:12px; border:1px solid #cbd5e1; border-radius:8px; margin-bottom:18px; font-size:14px; }
    .forgot { text-align:right; margin-top:-12px; margin-bottom:15px; }
    .forgot a { font-size:13px; color:#2563eb; text-decoration:none; }
    button { width:100%; padding:12px; background:#2563eb; border:none; color:white; font-size:15px; border-radius:8px; cursor:pointer; margin-top:5px; }
    .create-link { text-align:center; margin-top:15px; }
    .create-link a { color:#2563eb; text-decoration:none; font-weight:bold; }
    .error { color:red; font-size:14px; margin-bottom:12px; text-align:center; }
</style>

</head>
<body>

<div class="container">
    <h2>Log In</h2>

    <?php if($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="Enter your email" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <div class="forgot">
            <a href="#">Forgot Password?</a>
        </div>

        <button type="submit">Log In</button>

        <div class="create-link">
            Don't have an account? <a href="create-account.php">Create Account</a>
        </div>
    </form>
</div>

</body>
</html>
