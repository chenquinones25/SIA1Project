<?php
header('Content-Type: application/json; charset=utf-8');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if($conn->connect_error) die(json_encode(["error"=>"DB Connection Failed"]));

$sql = "SELECT bus_plate, action, terminal, log_time 
        FROM bus_logs 
        ORDER BY log_time DESC";

$res = $conn->query($sql);

$logs = [];
while($row = $res->fetch_assoc()) {
    $logs[$row['bus_plate']][] = [
        "action"   => $row['action'],
        "terminal" => $row['terminal'],
        "log_time" => $row['log_time']
    ];
}

echo json_encode($logs);
?>
