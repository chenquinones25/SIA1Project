<?php
// ================== ERROR REPORTING ==================
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

// ================== DB CONNECTION ==================
$host="localhost";
$user="root";
$pass="";
$db="siaproj_driver";

$conn = new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ================== SESSION ==================
if(session_status()===PHP_SESSION_NONE) session_start();
if(!isset($_SESSION['user_id'])) $_SESSION['user_id']=1;
if(!isset($_SESSION['username'])) $_SESSION['username']="Admin";

// ================== TERMINALS ==================
$terminals = [
    'Abra'=>['lat'=>13.466401146872807,'lng'=>120.77242420977359],
    'Mamburao'=>['lat'=>13.215887331811114,'lng'=>120.60138703703295],
    'Santa Cruz'=>['lat'=>13.073926508340579,'lng'=>120.72212467007117],
    'Sablayan'=>['lat'=>12.837448908789609,'lng'=>120.78276203702501],
    'San Jose'=>['lat'=>12.361310788455379,'lng'=>121.05916843701544],
];

// ================== TRAVEL TIMES ==================
$travel_times = [
    'Abra->Mamburao'=>60,
    'Mamburao->Santa Cruz'=>40,
    'Santa Cruz->Sablayan'=>120,
    'Sablayan->San Jose'=>180
];
?>
