<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ================== DB CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siaproj_driver";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ================= HARDCODED TERMINALS ===================
$terminals = [
    ['name'=>'Mamburao','lat'=>13.2159,'lng'=>120.6014],
    ['name'=>'San Jose','lat'=>12.3615,'lng'=>121.0592],
    ['name'=>'Abra','lat'=>13.4665,'lng'=>120.7724],
    ['name'=>'Sablayan','lat'=>12.8482,'lng'=>120.7812],
    ['name'=>'Santa Cruz','lat'=>13.0739,'lng'=>120.7221],
];

// ================== SESSION ==================
session_start();
if (!isset($_SESSION['admin_id'])){
    $_SESSION['admin_id'] = 1;
    $_SESSION['admin_username'] = "Admin";
}

// ================== AJAX FETCH ==================
if(isset($_GET['action'])){
    $action = $_GET['action'];

    if($action === 'getBuses'){
        $res = $conn->query("SELECT * FROM buses ORDER BY id DESC");
        $data = [];
        while($row = $res->fetch_assoc()) $data[] = $row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    if($action === 'getAnnouncements'){
        $res = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
        $data = [];
        while($row = $res->fetch_assoc()) $data[] = $row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    if($action === 'getFeedback'){
        $res = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC");
        $data = [];
        while($row = $res->fetch_assoc()) $data[] = $row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

// ================== POST ACTIONS ==================
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action = $_POST['action'] ?? '';

    if($action==='addBus'){
        $plate = trim($_POST['plate'] ?? '');
        $driver= trim($_POST['driver'] ?? '');
        $company= $_POST['company'] ?? '';
        $status = $_POST['status'] ?? 'Active';
        if($plate && $driver && $company){
            $stmt = $conn->prepare("INSERT INTO buses (plate, driver_name, company, status) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss",$plate,$driver,$company,$status);
            if($stmt->execute()){
                echo json_encode(['success'=>true]);
                exit;
            } else { http_response_code(500); echo json_encode(['error'=>$stmt->error]); exit; }
        } else { http_response_code(400); echo json_encode(['error'=>'All fields required']); exit; }
    }

    if($action==='updateBus'){
        $id=intval($_POST['id']);
        $plate=$_POST['plate'] ?? '';
        $driver=$_POST['driver'] ?? '';
        $company=$_POST['company'] ?? '';
        $status=$_POST['status'] ?? '';
        $lat=floatval($_POST['lat'] ?? 13.4417);
        $lng=floatval($_POST['lng'] ?? 120.7347);
        $stmt = $conn->prepare("UPDATE buses SET plate=?, driver_name=?, company=?, status=?, lat=?, lng=?, updated_at=NOW() WHERE id=?");
        $stmt->bind_param("sssiddi",$plate,$driver,$company,$status,$lat,$lng,$id);
        $stmt->execute();
        $stmt->close();
        exit;
    }

    if($action==='deleteBus'){
        $id=intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM buses WHERE id=?");
        $stmt->bind_param("i",$id);
        $stmt->execute();
        $stmt->close();
        exit;
    }

    if($action==='addAnnouncement'){
        $text=$_POST['text'] ?? '';
        $stmt=$conn->prepare("INSERT INTO announcements (text, created_at) VALUES (?, NOW())");
        $stmt->bind_param("s",$text);
        $stmt->execute();
        $stmt->close();
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard - Bus Tracker</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<style>
body{font-family:Arial,sans-serif;margin:0;height:100vh;display:flex;background:#f8fafc;}
.sidebar{width:260px;background:#0f172a;color:#fff;flex-direction:column;position:fixed;left:-260px;top:0;bottom:0;transition:.3s;z-index:1000;}
.sidebar.active{left:0;}
.sidebar h2{padding:16px;text-align:center;border-bottom:1px solid #1e293b;}
.nav a{display:block;padding:12px 18px;color:#cbd5e1;text-decoration:none;border-left:3px solid transparent;}
.nav a:hover,.nav a.active{background:#1e293b;color:#fff;border-left-color:#06b6d4;}
.hamburger{position:fixed;top:10px;left:10px;font-size:24px;cursor:pointer;color:#0f172a;z-index:1100;}
.main{flex:1;margin-left:0;transition:.3s;padding-top:56px;}
.main.shift{margin-left:260px;}
#map{height:400px;margin:10px;}
#dashboardBusList{padding:10px;background:#fff;border-top:1px solid #ddd;margin-top:10px;}
.btn{background:#06b6d4;border:none;padding:6px 10px;border-radius:4px;color:#fff;cursor:pointer;font-size:13px;}
.btn:hover{background:#0891b2;}
.hidden{display:none;}
table{width:100%;border-collapse:collapse;font-size:14px;margin-top:10px;}
th,td{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left;}
input,textarea,select{width:100%;padding:6px;margin:4px 0;border:1px solid #cbd5e1;border-radius:4px;}
textarea{resize:none;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.form-grid .full{grid-column:1/-1;}
.term-btn{padding:6px 8px;margin:4px 2px;border:none;border-radius:6px;cursor:pointer;background:#2563eb;color:white;}
.term-btn:hover{background:#1d4ed8;}
</style>
</head>
<body>
<div class="hamburger" onclick="toggleSidebar()">☰</div>
<div class="sidebar" id="sidebar">
<h2>Admin</h2>
<div class="nav">
<a href="#" class="active" data-section="dashboard">📍 Dashboard</a>
<a href="#" data-section="buses">🚌 Bus Management</a>
<a href="#" data-section="announcements">📢 Announcements</a>
<a href="#" data-section="feedback">💬 Feedback</a>
</div>
</div>
<div class="main" id="mainContent">
<div style="height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-bottom:1px solid #ddd;background:#fff;">
<div><strong id="pageTitle">Dashboard</strong><div style="font-size:12px;color:#64748b" id="pageSubtitle">Live bus tracking map</div></div>
<div style="font-size:12px;color:#64748b">Last update: <span id="lastUpdate">-</span></div>
</div>
<div style="padding:10px;">
<span style="font-size:22px;">📍</span>
<strong>Active Buses:</strong>
<span id="activeBusCount" style="font-weight:bold;color:#06b6d4;font-size:18px;">0</span>
</div>

<!-- DASHBOARD -->
<div id="section-dashboard" class="section">
<div class="panel" style="padding:10px; background:white; border-radius:8px; margin-bottom:10px;">
<h3>Select Terminal</h3>
<?php foreach($terminals as $t): ?>
<button class="term-btn" onclick="goToTerminal(<?= $t['lat'] ?>,<?= $t['lng'] ?>)"><?= htmlspecialchars($t['name']) ?></button>
<?php endforeach; ?>
</div>
<div id="map"></div>
<div id="dashboardBusList"></div>
</div>

<!-- Bus Management -->
<div id="section-buses" class="section hidden" style="padding:16px;">
<h3>Bus Management</h3>
<form id="addBusForm" class="form-grid" autocomplete="off">
<input type="text" id="busPlate" placeholder="Plate Number" required>
<input type="text" id="busDriver" placeholder="Driver Name" required>
<select id="busCompany" required>
<option value="">Select Bus Type</option>
<option value="Roro">Roro</option>
<option value="Ceres">Ceres</option>
<option value="Partas">Partas</option>
</select>
<select id="busStatus">
<option value="Active">Active</option>
<option value="Not Active">Not Active</option>
</select>
<div class="full"><button class="btn" type="submit">+ Add Bus</button></div>
</form>
<hr>
<div style="margin-bottom:10px;">
<label for="filterCompany">Filter by Company:</label>
<select id="filterCompany">
<option value="">All Companies</option>
<option value="Roro">Roro</option>
<option value="Ceres">Ceres</option>
<option value="Partas">Partas</option>
</select>
</div>
<h4>All Buses</h4>
<button class="btn" onclick="toggleBusTable()">Show Bus Table</button>
<div id="busListTable" class="hidden"></div>
</div>

<!-- Announcements -->
<div id="section-announcements" class="section hidden" style="padding:16px;">
<h3>Announcements</h3>
<textarea id="announceText" rows="4" placeholder="Type announcement here..."></textarea>
<button class="btn" onclick="postAnnouncement()">Post Announcement</button>
<div id="announcementList" style="margin-top:10px;"></div>
</div>

<!-- Feedback -->
<div id="section-feedback" class="section hidden" style="padding:16px;">
<h3>User Feedback</h3>
<div id="feedbackList">Loading feedback...</div>
</div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
// SIDEBAR
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('active');document.getElementById('mainContent').classList.toggle('shift');}
document.querySelectorAll('.nav a').forEach(link=>{
link.addEventListener('click',()=>{
document.querySelectorAll('.nav a').forEach(a=>a.classList.remove('active'));
link.classList.add('active');
document.querySelectorAll('.section').forEach(sec=>sec.classList.add('hidden'));
document.getElementById('section-'+link.dataset.section).classList.remove('hidden');
document.getElementById('pageTitle').textContent = link.textContent.trim();
if(link.dataset.section==='feedback') fetchFeedbackPage();
if(link.dataset.section==='announcements') loadAnnouncements();
});
});

// MAP
let map, markers={};
function initMap(){
    map = L.map('map').setView([12.75,120.65], 10);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);

    const terminalIcon = L.icon({iconUrl:'https://maps.google.com/mapfiles/kml/paddle/red-circle.png',iconSize:[32,32],iconAnchor:[16,32]});
    <?php foreach($terminals as $t): ?>
        L.marker([<?= $t['lat'] ?>, <?= $t['lng'] ?>], {icon: terminalIcon})
        .addTo(map)
        .bindPopup("<b><?= htmlspecialchars($t['name']) ?></b>");
    <?php endforeach; ?>

    fetchBuses();
    setInterval(fetchBuses,5000);
}

function goToTerminal(lat,lng){map.setView([lat,lng],12);}

// FETCH BUSES
function fetchBuses(){
fetch("?action=getBuses").then(r=>r.json()).then(buses=>{
const activeCount = buses.filter(b=>b.status==='Active').length;
document.getElementById("activeBusCount").textContent = activeCount;
renderBuses(buses);
renderBusTable(buses);
renderDashboardBusList(buses);
document.getElementById('lastUpdate').textContent = new Date().toLocaleTimeString();
}).catch(console.error);
}

// RENDER MAP MARKERS
function renderBuses(buses){
const existingKeys = new Set(Object.keys(markers));
buses.forEach(b=>{
const key='bus_'+b.id; existingKeys.delete(key);
const pos=[parseFloat(b.lat)||12.75,parseFloat(b.lng)||120.65];
let iconUrl="https://maps.google.com/mapfiles/kml/paddle/blu-circle.png";
if(b.company==="Ceres") iconUrl="https://maps.google.com/mapfiles/kml/paddle/grn-circle.png";
if(b.company==="Partas") iconUrl="https://maps.google.com/mapfiles/kml/paddle/ylw-circle.png";
const busIcon=L.icon({iconUrl,iconSize:[32,32],iconAnchor:[16,32]});
if(!markers[key]){
markers[key]=L.marker(pos,{icon:busIcon,draggable:true}).addTo(map)
.bindPopup(`<b>${b.plate}</b><br>Driver: ${b.driver_name}<br>Status: ${b.status}`);
markers[key].on('dragend',e=>{
const latlng=e.target.getLatLng();
updateBusLocation(b.id,b.plate,b.driver_name,b.company,b.status,latlng.lat,latlng.lng);
});
} else {markers[key].setLatLng(pos); markers[key].setIcon(busIcon);}
});
existingKeys.forEach(k=>{map.removeLayer(markers[k]); delete markers[k];});
}

// DASHBOARD LIST
function renderDashboardBusList(buses){
let html=""; buses.forEach(b=>{
html+=`<div style="padding:6px;border-bottom:1px solid #ddd;font-size:14px;">
🚌 <strong>${b.plate}</strong><br>👨‍✈️ Driver: <strong>${b.driver_name}</strong>
<br>📍 Location: [${b.lat},${b.lng}]<br>📌 Status: <span style="color:${b.status==='Active'?'#12b886':'#ef4444'};">${b.status}</span></div>`;
});
document.getElementById("dashboardBusList").innerHTML=html;
}

// CRUD, ANNOUNCEMENTS, FEEDBACK, BUS TABLE
// ... (same logic as previous snippet, including toggleBusTable function)
</script>
</body>
</html>
