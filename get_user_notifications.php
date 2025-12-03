<?php
// ================== DB CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ================== AJAX FETCH ==================
if(isset($_GET['action'])){
    $action = $_GET['action'];

    if($action=='getBuses'){
        $res=$conn->query("SELECT * FROM buses ORDER BY id DESC");
        $data=[];
        while($row=$res->fetch_assoc()) $data[]=$row;
        echo json_encode($data); exit;
    }

    if($action=='getAnnouncements'){
        $res=$conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
        $data=[];
        while($row=$res->fetch_assoc()) $data[]=$row;
        echo json_encode($data); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bus Tracker User Dashboard</title>
<style>
body {font-family: Arial, sans-serif; margin:0; padding:0; background:#f8fafc;}
header {background:#0f172a; color:#fff; padding:12px 16px; font-size:18px;}
#map {height:400px; margin:10px;}
#busList, #announcementList {padding:10px; background:#fff; margin:10px; border-radius:4px;}
table {width:100%; border-collapse:collapse; font-size:14px;}
th,td {padding:8px; border-bottom:1px solid #e2e8f0; text-align:left;}
h3 {margin-top:0;}
</style>
</head>
<body>

<header>Bus Tracker</header>

<div id="map"></div>

<div id="busList">
    <h3>Active Buses</h3>
    <div id="busTable">Loading...</div>
</div>

<div id="announcementList">
    <h3>Announcements</h3>
    <div id="announcements">Loading...</div>
</div>


<script>
let map, markers={}, autoTimer;
const MINDORO_BOUNDS={north:13.7,south:12.2,west:120.2,east:121.1};

function initMap(){
    map = new google.maps.Map(document.getElementById('map'),{
        center:{lat:12.75,lng:120.65},
        zoom:10,
        restriction:{latLngBounds:MINDORO_BOUNDS,strictBounds:true},
        gestureHandling:"greedy", mapTypeControl:false
    });
    fetchBuses();
    autoTimer=setInterval(fetchBuses,5000);
}

function fetchBuses(){
    fetch("?action=getBuses").then(r=>r.json()).then(buses=>{
        renderBuses(buses);
        renderBusTable(buses);
    });
}

function renderBuses(buses){
    buses.forEach(b=>{
        const key='bus_'+b.id;
        const pos={lat:parseFloat(b.lat)||0,lng:parseFloat(b.lng)||0};
        if(!markers[key]){
            markers[key]=new google.maps.Marker({
                map,
                position:pos,
                title:b.name,
                icon:b.status=='Active' ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                                         : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png'
            });
        } else {
            markers[key].setPosition(pos);
            markers[key].setIcon(b.status=='Active' ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                                                     : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png');
        }
    });
}

function renderBusTable(buses){
    let html='<table><tr><th>Bus</th><th>Plate</th><th>Driver</th><th>Status</th></tr>';
    buses.forEach(b=>{
        html += `<tr>
                    <td>${b.name}</td>
                    <td>${b.plate}</td>
                    <td>${b.driver_name}</td>
                    <td>${b.status}</td>
                 </tr>`;
    });
    html += '</table>';
    document.getElementById('busTable').innerHTML = html;
}

function loadAnnouncements(){
    fetch("?action=getAnnouncements")
    .then(r => r.json())
    .then(data => {
        let html = '';
        if(data.length===0) html = '<p>No announcements yet.</p>';
        data.forEach(a=>{
            let time = new Date(a.created_at).toLocaleString();
            html += `<div style="border-bottom:1px solid #ccc; padding:6px 0; margin:4px 0;">
                        <strong>${time}</strong><br>${a.text}
                     </div>`;
        });
        document.getElementById('announcements').innerHTML = html;
    });
}
loadAnnouncements();
setInterval(loadAnnouncements, 10000); // refresh every 10 sec

window.onload=initMap;
</script>

</body>
</html>
