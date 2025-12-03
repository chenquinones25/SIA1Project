<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";
$conn = new mysqli($host, $user, $pass, $db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$res = $conn->query("SELECT * FROM buses");
$buses = [];
while($row = $res->fetch_assoc()){
    $buses[] = $row;
}

header('Content-Type: application/json');
echo json_encode($buses);
