<?php
// Tiyakin na ang file na ito ay may koneksyon sa database at logic para sa data.

$host="localhost";
$user="root";
$pass="";
$db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ================== FETCH BUSES ==================
$buses = [];
$res = $conn->query("SELECT * FROM buses ORDER BY company, plate");
while($row = $res->fetch_assoc()) $buses[] = $row;

// ================== TERMINALS & TRAVEL TIMES (Para magamit ng JS) ==================
$terminals = [
    ['id'=>1, 'name'=>'Abra','lat'=>13.466401146872807,'lng'=>120.77242420977359],
    ['id'=>2, 'name'=>'Mamburao','lat'=>13.215887331811114,'lng'=>120.60138703703295],
    ['id'=>3, 'name'=>'Santa Cruz','lat'=>13.073926508340579,'lng'=>120.72212467007117],
    ['id'=>4, 'name'=>'Sablayan','lat'=>12.837448908789609,'lng'=>120.78276203702501],
    ['id'=>5, 'name'=>'San Jose','lat'=>12.361310788455379,'lng'=>121.05916843701544],
];
$travel_times = [
    'Abra->Mamburao'=>60,
    'Mamburao->Santa Cruz'=>40,
    'Santa Cruz->Sablayan'=>120,
    'Sablayan->San Jose'=>180
];

// I-encode ang lahat ng kailangan na data sa isang array
$data = [
    'buses' => $buses,
    'terminals' => $terminals,
    'travel_times' => $travel_times
];

// Output ang data sa JSON format
header('Content-Type: application/json');
echo json_encode($data);

// Huwag kalimutan isara ang koneksyon
$conn->close();
?>