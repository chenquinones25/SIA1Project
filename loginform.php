<?php
session_start();

// Define the correct file names
$DASHBOARD_PAGE = "user_dashboard.php";
$LOGIN_PAGE = basename($_SERVER['PHP_SELF']); // 'loginform.php'

// Dummy login credentials (Para sa testing)
$valid_email = "juan@example.com";
$valid_password = "123456";

// NOTE: Para gumana ang system, dapat may $_SESSION['user_id'] ka pagkatapos ng login.
// Gagamitin natin ang dummy ID 1 para sa demo.

// ====================================================================
// 1. LOGOUT HANDLER (Clear session and redirect to the clean login page)
// ====================================================================
if (isset($_GET['logout'])) {
    // I-clear ang session para i-redirect sila pabalik sa login form.
    session_unset();
    session_destroy();
    header("Location: " . $LOGIN_PAGE);
    exit;
}

// ====================================================================
// 2. REDIRECT IF ALREADY LOGGED IN
// (Kung ang user ay naka-login na, diretsong dashboard na)
// ====================================================================
if (isset($_SESSION['user_email'])) {
    header("Location: " . $DASHBOARD_PAGE );
    exit;
}

// ====================================================================
// 3. HANDLE REGULAR EMAIL/PASSWORD LOGIN
// ====================================================================
if (isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email === $valid_email && $password === $valid_password) {
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = "Juan Dela Cruz";
        $_SESSION['user_picture'] = "";
        $_SESSION['user_id'] = 1; // Itakda ang user_id dito para sa dashboard check
        
        // Redirect sa dashboard pagkatapos ng successful manual login
        header("Location: " . $DASHBOARD_PAGE);
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}

// ====================================================================
// 4. HANDLE GOOGLE LOGIN (AJAX response)
// ====================================================================
if (isset($_POST['id_token'])) {
    $id_token = $_POST['id_token'];
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;
    $response = @file_get_contents($url);
    $user_data = json_decode($response, true);

    if (!empty($user_data["email"])) {
        $_SESSION['user_email'] = $user_data['email'];
        $_SESSION['user_name'] = $user_data['name'];
        $_SESSION['user_picture'] = $user_data['picture'];
        $_SESSION['user_id'] = 1; // Itakda ang user_id dito para sa dashboard check
        echo json_encode(['status' => 'success']); // Signal success to JS
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Google token']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Form</title>

<script src="https://accounts.google.com/gsi/client" async defer></script>

<style>
    body {
        font-family: Arial;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        background: #f0f0f0;
    }
    .container {
        background: white;
        padding: 30px;
        width: 300px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 0 12px rgba(0,0,0,0.1);
    }
    input[type=email], input[type=password] {
        width: 100%;
        padding: 10px;
        margin-top: 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
    }
    button {
        width: 100%;
        padding: 10px;
        background: #4285F4;
        color: white;
        border: none;
        border-radius: 5px;
        margin-top: 10px;
        cursor: pointer;
    }
    .forgot {
        font-size: 0.9em;
        margin-top: 8px;
        display: block;
    }
    .error {
        color: red;
        margin: 10px 0;
    }
    .google-area { margin-top: 20px; }
</style>
</head>

<body>
<div class="container">

<?php if (!isset($_SESSION['user_email'])): ?>

    <h2>Login</h2>

    <?php if (!empty($error)) echo "<p class='error'>".htmlspecialchars($error)."</p>"; ?>

    <form method="post">
        <input type="email" name="email" placeholder="Email" required 
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        <input type="password" name="password" placeholder="Password" required>
        <a href="#" class="forgot">Forgot Password?</a>
        <button type="submit" name="login">Login</button>
          <a href="createaccount.php">
        <button type="button" style="width:100%; padding:10px; background:#34A853; color:white; border:none; border-radius:5px; margin-top:10px; cursor:pointer;">
            Create Account
        </button>
    </a>
    </form>

    <div class="google-area">

        <div id="g_id_onload"
            data-client_id="1046148444705-02qsom3918e4csuam6avtcr5gj2ug6vh.apps.googleusercontent.com"
            data-callback="handleCredentialResponse"
            data-auto_prompt="false">
        </div>

        <div class="g_id_signin"
            data-type="standard"
            data-shape="rectangular"
            data-theme="outline"
            data-text="signin_with"
            data-size="large"
            data-logo_alignment="left">
        </div>

    </div>

    <script>
    function handleCredentialResponse(response) {
        fetch("", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "id_token=" + response.credential
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                // Redirect sa dashboard pagkatapos ng successful Google login
                setTimeout(() => {
                    location.href = "user_dashboard.php"; // changed: direct redirect
                }, 500);
            } else {
                alert("Google login failed: " + (data.message || "Unknown error"));
            }
        })
        .catch(err => console.error("Error:", err));
    }
    </script>

<?php else: ?>
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>
    <p>Redirecting to dashboard...</p>
<?php endif; ?>

</div>
</body>
</html>