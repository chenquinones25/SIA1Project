<?php
$host="localhost"; $user="root"; $pass=""; $db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed");

$plate=$_POST['plate']??'';
$action=$_POST['action']??'';
$terminal=$_POST['terminal']??'';

if(!$plate || !$action || !$terminal) die("❌ Invalid request");

$stmt=$conn->prepare("INSERT INTO bus_logs(bus_plate,action,terminal,log_time) VALUES (?,?,?,NOW())");
$stmt->bind_param("sss",$plate,$action,$terminal);
$stmt->execute();

echo "✔ Log saved: $plate - $action @ $terminal";