<?php
// ================== DATABASE CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// You can still use the database later if needed
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FleetWatch</title>

<style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:"Times New Roman", serif; }
    body {
        height:100vh; width:100%;
        background: linear-gradient(to bottom, #1e90ff, #7ec8ff);
        display:flex; justify-content:center; align-items:center;
        flex-direction:column; overflow:hidden; text-align:center;
        padding:20px;
    }
    .bus-img { 
        width:clamp(150px,25vw,250px); 
        height:auto; 
        margin-bottom:30px; 
    }
    .title { font-size:clamp(30px,7vw,70px); font-weight:bold; color:#1e3a8a; margin-bottom:20px; }
    .get-started-btn {
        font-size:clamp(16px,2vw,24px); color:white; background-color:#08204c;
        padding:15px 40px; border:none; border-radius:10px; cursor:pointer; transition: all 0.3s ease;
        margin-top:40px;
    }
    .bus-container {
    background: white;           /* White background */
    padding: 20px;               /* Space around the image */
    border-radius: 50%;          /* Makes it circular; use 12px for rounded rectangle */
    display: inline-block;       /* Shrinks container to image size */
    margin-bottom: 30px;
}

.bus-img {
    width: clamp(150px, 25vw, 250px);
    height: auto;
    display: block;
}

    .get-started-btn:hover { background-color:#1e3a8a; transform: scale(1.05); }
</style>
</head>
<body>

<!-- Bus Image -->
<img src="image.png" alt="Bus Image" class="bus-img">

<!-- Title -->
<div class="title">FLEETWATCH</div>

<!-- Get Started Button -->
<button class="get-started-btn" onclick="goNextPage()">Get Started</button>

<script>
    function goNextPage() {
        window.location.href = "loginform.php"; // or your dashboard page
    }
</script>

</body>
</html>
