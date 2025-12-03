<?php
session_start();
include "db.php";

// If already logged in
if(isset($_SESSION['user_id'])){
    header("Location: user_dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>

<style>
body{
    margin:0; font-family:Arial, sans-serif;
    background:#f5f6f8; display:flex; justify-content:center; align-items:center;
    height:100vh;
}
.container{
    width:340px; padding:25px; border-radius:10px; background:white;
    box-shadow:0 0 12px rgba(0,0,0,.08);
}
h2{text-align:center; margin-bottom:25px; font-weight:600; color:#222;}
input{
    width:100%; padding:11px; margin:6px 0 14px 0; border:1px solid #d1d5db; border-radius:6px;
    font-size:15px;
}
input:focus{border-color:#0a7cff; outline:none;}
button{
    width:100%; padding:11px; background:#0a7cff; color:white;
    border:none; border-radius:6px; cursor:pointer; font-size:15px; font-weight:bold;
}
button:hover{background:#0666d1;}
.forgot-link{
    font-size:13px; color:#0a7cff; display:block; margin-bottom:12px;
}
.google-btn{ width:100%; margin-top:15px; }
.note{font-size:13px; text-align:center; color:#666; margin-top:8px;}
.create-btn{
    margin-top:15px; width:100%; text-align:center; padding:10px;
    border:1px solid #0a7cff; border-radius:6px; font-size:15px; cursor:pointer;
    color:#0a7cff; font-weight:bold; background:white;
}
.create-btn:hover{background:#e6f0ff;}
</style>

<script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>
<div class="container">

    <h2>Welcome Back</h2>

    <!-- NORMAL LOGIN -->
    <form action="login_process.php" method="POST">
        <input type="email" name="email" placeholder="Email address" required>
        <input type="password" name="password" placeholder="Password" required>

        <a class="forgot-link" href="forgot_password.php">Forgot Password?</a>

        <button type="submit">Login</button>
    </form>

    <div class="note">or</div>

    <!-- GOOGLE LOGIN BUTTON SA BABA -->
    <div id="googleLogin" class="google-btn"></div>

    <div class="note">continue with Google</div>

    <!-- Create Account -->
    <a href="createaccount.php">
        <div class="create-btn">Create Account</div>
    </a>

</div>

<script>
// GOOGLE LOGIN INIT
window.onload = function(){
    google.accounts.id.initialize({
        client_id: "895285298690-8a4mhffb979sh97bjc029q8jarsd3a2g.apps.googleusercontent.com",
        callback: handleCredentialResponse
    });
    google.accounts.id.renderButton(
        document.getElementById("googleLogin"),
        { theme: "outline", size: "large", width:"100%" }
    );
};

function handleCredentialResponse(response){
    fetch("google_auth.php", {
        method:"POST",
        headers:{"Content-Type":"application/json"},
        body:JSON.stringify({cred:response.credential})
    })
    .then(res => res.json())
    .then(data =>{
        if(data.success){
            window.location = "user_dashboard.php";
        } else {
            alert("Google login failed.");
        }
    });
}
</script>

</body>
</html>
