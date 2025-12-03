<?php
// DB CONNECTION
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id         = $_POST['id'];
$status     = $_POST['status'];

$arrival_1  = $_POST['arrival_1'];
$arrival_2  = $_POST['arrival_2'];
$arrival_3  = $_POST['arrival_3'];
$arrival_4  = $_POST['arrival_4'];
$arrival_5  = $_POST['arrival_5'];

$sql = "UPDATE buses SET 
        status=?,
        arrival_1=?, 
        arrival_2=?,
        arrival_3=?,
        arrival_4=?,
        arrival_5=?
        WHERE id=?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssi",
    $status,
    $arrival_1,
    $arrival_2,
    $arrival_3,
    $arrival_4,
    $arrival_5,
    $id
);

if ($stmt->execute()) {
    echo "<script>alert('Bus updated successfully'); window.location='admin_dashboard.php';</script>";
} else {
    echo "Error: " . $stmt->error;
}
