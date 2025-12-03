<?php
// ===== DATABASE CONNECTION =====
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

session_start();
$message = "";
$step = "email"; // Default first step

// ===== SEND OTP =====
if (isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $otp = rand(100000, 999999);
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_otp'] = $otp;

        // SEND EMAIL (PHPMailer)
        require 'vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer();
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'YOUR_EMAIL@gmail.com';
        $mail->Password = 'YOUR_APP_PASSWORD';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('YOUR_EMAIL@gmail.com', 'Password Reset');
        $mail->addAddress($email);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = "Your OTP code is: $otp";

        if ($mail->send()) {
            $message = "OTP sent to your email.";
            $step = "otp";
        } else {
            $message = "Error sending email.";
        }
    } else {
        $message = "Email not found.";
    }
}

// ===== VERIFY OTP & RESET PASSWORD =====
if (isset($_POST['reset_pass'])) {
    $entered = $_POST['otp'];
    $newpass = password_hash($_POST['newpass'], PASSWORD_DEFAULT);

    if ($entered == $_SESSION['reset_otp']) {
        $email = $_SESSION['reset_email'];

        $upd = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $upd->bind_param("ss", $newpass, $email);
        $upd->execute();

        unset($_SESSION['reset_email'], $_SESSION['reset_otp']);
        echo "<script>alert('Password Changed Successfully!'); window.location='login.php';</script>";
        exit();
    } else {
        $message = "Invalid OTP!";
        $step = "otp";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Forgot Password</title>
<style>
body { background:#f2f5f8; display:flex; justify-content:center; align-items:center; height:100vh; }
.box { background:#fff; padding:35px; width:360px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.1); }
input { width:100%; padding:12px; margin-bottom:10px; border:1px solid #aaa; border-radius:8px; }
.btn { width:100%; padding:12px; border:none; background:#1f3c88; color:#fff; border-radius:8px; cursor:pointer; }
.btn:hover { background:#162c6b; }
.msg { color:red; margin-bottom:10px; font-size:14px; }
a { display:block; text-align:center; margin-top:10px; text-decoration:none; }
</style>
</head>
<body>
<div class="box">
<h3>Forgot Password</h3>

<?php if ($message != "") echo "<div class='msg'>$message</div>"; ?>

<?php if ($step == "email"): ?>
<form method="POST">
    <input type="email" name="email" placeholder="Enter Email" required>
    <button class="btn" name="send_otp">Send OTP</button>
</form>

<?php elseif ($step == "otp"): ?>
<form method="POST">
    <input type="text" name="otp" placeholder="Enter OTP Code" required>
    <input type="password" name="newpass" placeholder="New Password" required>
    <button class="btn" name="reset_pass">Reset Password</button>
</form>
<?php endif; ?>

<a href="login.php">Back to Login</a>
</div>
</body>
</html>
