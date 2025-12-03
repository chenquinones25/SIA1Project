<?php
$host="localhost"; $user="root"; $pass=""; $db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$plate=$_POST['bus_plate']??'';
$action=$_POST['action']??'';
$lat=$_POST['lat']??0;
$lng=$_POST['lng']??0;

if($plate && $action){
    // Update bus location in buses table
    $stmt=$conn->prepare("UPDATE buses SET lat=?, lng=? WHERE plate=?");
    $stmt->bind_param("dds",$lat,$lng,$plate);
    $stmt->execute();
    $stmt->close();

    // Insert log
    $stmt2=$conn->prepare("INSERT INTO bus_logs (bus_plate, action, lat, lng) VALUES (?,?,?,?)");
    $stmt2->bind_param("ssdd",$plate,$action,$lat,$lng);
    $stmt2->execute();
    $stmt2->close();
}

$conn->close();
?>
