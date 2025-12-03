<?php
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

// ================== DB CONNECTION ==================
$host="localhost";
$user="root";
$pass="";
$db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

// ================== TERMINALS ==================
$terminals = [
    'Abra'=>['lat'=>13.466401146872807,'lng'=>120.77242420977359],
    'Mamburao'=>['lat'=>13.215887331811114,'lng'=>120.60138703703295],
    'Santa Cruz'=>['lat'=>13.073926508340579,'lng'=>120.72212467007117],
    'Sablayan'=>['lat'=>12.837448908789609,'lng'=>120.78276203702501],
    'San Jose'=>['lat'=>12.361310788455379,'lng'=>121.05916843701544],
];

$terminal_names_ordered = array_keys($terminals);
$arrival_columns = ['arrival_1', 'arrival_2', 'arrival_3', 'arrival_4', 'arrival_5'];

// ================== ANALYTICS ==================
// Fetch count of all buses
$res_total = $conn->query("SELECT COUNT(*) AS total FROM buses");
$total_buses = $res_total->fetch_assoc()['total'] ?? 0;

// Fetch count of active buses
$res_active = $conn->query("SELECT COUNT(*) AS active FROM buses WHERE status = 'Active'");
$active_buses = $res_active->fetch_assoc()['active'] ?? 0;

// Count of terminals is based on the hardcoded PHP array
$total_terminals = count($terminals);

// ================== SESSION ==================
session_start();

// ===== LOGOUT ACTION (END SESSION) =====
if(isset($_GET['action']) && $_GET['action'] === 'logout'){
    // Unset all session variables
    $_SESSION = array();

    // Destroy the session
    session_destroy();

    // Redirect to the login page (or the entry page)
    header("Location: index.php");
    exit;
}

// Default session variables for admin access if not set
if(!isset($_SESSION['user_id'])) $_SESSION['user_id']=1;
if(!isset($_SESSION['username'])) $_SESSION['username']="Admin";
if(!isset($_SESSION['admin_name'])) $_SESSION['admin_name'] = $_SESSION['username'];
if(!isset($_SESSION['admin_address'])) $_SESSION['admin_address'] = "123 Main St, Mamburao, Occidental Mindoro";
if(!isset($_SESSION['admin_email'])) $_SESSION['admin_email'] = "admin@example.com";
if(!isset($_SESSION['admin_contact'])) $_SESSION['admin_contact'] = "+63 912 345 6789";

// Make local copies for use in HTML
$admin_name = $_SESSION['admin_name'];
$admin_address = $_SESSION['admin_address'];
$admin_email = $_SESSION['admin_email'];
$admin_contact = $_SESSION['admin_contact'];

// ================== AJAX GET ACTIONS ==================
if(isset($_GET['action'])){
    $action=$_GET['action'];
    if($action==='getBuses'){
        $res=$conn->query("SELECT * FROM buses ORDER BY id DESC");
        $data=[];
        while($row=$res->fetch_assoc()) $data[]=$row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    if($action==='getAnnouncements'){
        $res=$conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
        $data=[];
        while($row=$res->fetch_assoc()) $data[]=$row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    if($action==='getFeedback'){
        $res=$conn->query("SELECT * FROM feedback ORDER BY created_at DESC");
        $data=[];
        while($row=$res->fetch_assoc()) $data[]=$row;
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}

// ================== POST ACTIONS ==================
if($_SERVER['REQUEST_METHOD']==='POST'){
    $input=json_decode(file_get_contents('php://input'),true);
    if(!$input) $input=$_POST;
    $action=$input['action'] ?? '';

    header('Content-Type: application/json');

    // ===== UPDATE ACCOUNT INFO (updates session only) =====
    if($action === 'updateAccount'){
        // update session vars for current user (no DB persistence)
        $name = $input['name'] ?? $_SESSION['admin_name'];
        $address = $input['address'] ?? $_SESSION['admin_address'];
        $email = $input['email'] ?? $_SESSION['admin_email'];
        $contact = $input['contact'] ?? $_SESSION['admin_contact'];

        $_SESSION['admin_name'] = $name;
        $_SESSION['admin_address'] = $address;
        $_SESSION['admin_email'] = $email;
        $_SESSION['admin_contact'] = $contact;

        echo json_encode(['success' => true, 'message' => 'Account updated in session', 'account'=>[
            'name'=>$_SESSION['admin_name'],
            'address'=>$_SESSION['admin_address'],
            'email'=>$_SESSION['admin_email'],
            'contact'=>$_SESSION['admin_contact'],
        ]]);
        exit;
    }

    // ===== ADD BUS =====
    if($action==='addBus'){
        $plate=$input['plate'] ?? '';
        $driver=$input['driver'] ?? '';
        $conductor=$input['conductor'] ?? '';
        $terminal=$input['terminal'] ?? '';
        $status=$input['status'] ?? '';
        $company=$input['company'] ?? '';

        $lat = $terminals[$terminal]['lat'] ?? 0;
        $lng = $terminals[$terminal]['lng'] ?? 0;

        $stmt=$conn->prepare("INSERT INTO buses (name,plate,driver_name,conductor_name,company,status,lat,lng,passengers,location,terminal,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())");
        $passengers=0; $location='';
        $stmt->bind_param("ssssssissss",$plate,$plate,$driver,$conductor,$company,$status,$lat,$lng,$passengers,$location,$terminal);
        if($stmt->execute()){
            $id = $stmt->insert_id;
            $newBus = $conn->query("SELECT * FROM buses WHERE id=$id")->fetch_assoc();
            echo json_encode(['success'=>true,'message'=>'Bus added successfully','newBus'=>$newBus]);
        } else {
            echo json_encode(['success'=>false,'message'=>$stmt->error]);
        }
        exit;
    }

    // ===== DELETE BUS =====
    if($action==='deleteBus'){
        $id=$input['id'];
        $conn->query("DELETE FROM buses WHERE id=$id");
        echo json_encode(['success'=>true]);
        exit;
    }

    // ===== UPDATE BUS =====
    if($action==='updateBus'){
        $id=(int)$input['id'];
        $driver=$input['driver'] ?? '';
        $conductor=$input['conductor'] ?? '';
        $terminal=$input['terminal'] ?? '';
        $company=$input['company'] ?? '';

        // Get all 5 arrival times
        $a1=$input['arrival_1'] ?? '0000-00-00 00:00:00';
        $a2=$input['arrival_2'] ?? '0000-00-00 00:00:00';
        $a3=$input['arrival_3'] ?? '0000-00-00 00:00:00';
        $a4=$input['arrival_4'] ?? '0000-00-00 00:00:00';
        $a5=$input['arrival_5'] ?? '0000-00-00 00:00:00';

        $lat = $terminals[$terminal]['lat'] ?? 0;
        $lng = $terminals[$terminal]['lng'] ?? 0;

        $sql = "UPDATE buses SET driver_name=?, conductor_name=?, terminal=?, company=?, lat=?, lng=?, arrival_1=?, arrival_2=?, arrival_3=?, arrival_4=?, arrival_5=?, updated_at=NOW() WHERE id=?";
        $stmt=$conn->prepare($sql);
        $stmt->bind_param("ssssdssssssi",$driver,$conductor,$terminal,$company,$lat,$lng,$a1,$a2,$a3,$a4,$a5,$id);

        if($stmt->execute()){
            echo json_encode(['success'=>true,'message'=>'Bus updated successfully']);
        } else {
            echo json_encode(['success'=>false,'message'=>$stmt->error]);
        }
        exit;
    }

    // ===== CONFIRM ARRIVAL =====
    if($action==='confirmArrival'){
        $id = (int)$input['id'];
        $terminal = $input['terminal'] ?? '';

        $terminalMap = [
            'Abra'=>'arrival_1', 'Mamburao'=>'arrival_2', 'Santa Cruz'=>'arrival_3',
            'Sablayan'=>'arrival_4', 'San Jose'=>'arrival_5'
        ];

        if(isset($terminalMap[$terminal])){
            $arrivalCol = $terminalMap[$terminal];
            $now = date('Y-m-d H:i:s');
            // Update the arrival time column, status, and current terminal
            $conn->query("UPDATE buses SET status='Arrived', $arrivalCol='$now', terminal='$terminal', updated_at=NOW() WHERE id=$id");
        } else {
            // Fallback if terminal is not mapped (only updates status)
            $conn->query("UPDATE buses SET status='Arrived', updated_at=NOW() WHERE id=$id");
        }

        echo json_encode(['success'=>true]);
        exit;
    }

    // ===== ADD ANNOUNCEMENT =====
    if($action==='addAnnouncement'){
        $text = $input['text'] ?? '';
        // 1. Save Announcement
        $stmt = $conn->prepare("INSERT INTO announcements (text, created_at) VALUES (?, NOW())");
        $stmt->bind_param("s", $text);
        $stmt->execute();

        // Get announcement ID
        $announcement_id = $stmt->insert_id;

        // 2. Notify ALL USERS (NOTE: Requires a 'users' and 'user_notification' table)
        $users = $conn->query("SELECT id FROM users");

        while($u = $users->fetch_assoc()){
            $uid = $u['id'];
            $stmt2 = $conn->prepare("
                INSERT INTO user_notification (message, created_at, user_id, announcement_id, is_read)
                VALUES (?, NOW(), ?, ?, 0)
            ");
            $stmt2->bind_param("sii", $text, $uid, $announcement_id);
            @$stmt2->execute(); // Using @ to suppress error if table/user_id is missing
        }

        echo json_encode(['success'=>true, 'message'=>'Announcement posted & users notified']);
        exit;
    }

    // ===== ADD FEEDBACK (Admin submitting internal feedback) =====
    if($action==='addFeedback'){
        $text=$input['text'] ?? '';
        $stars=$input['stars'] ?? 0;
        $stmt=$conn->prepare("INSERT INTO feedback (user_name,comment,rating,created_at) VALUES (?,?,?,NOW())");
        $stmt->bind_param("ssi",$_SESSION['username'],$text,$stars);
        $stmt->execute();
        echo json_encode(['success'=>true]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Bus Tracker System | Admin</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ======================== CSS VARIABLES ======================== */
:root{
    --blue: #0ea5e9;
    --blue-dark: #0284c7;
    --bg: #f0f7ff;
    --white: #ffffff;
    --text: #1f2937;
    --border: #e5e7eb;
    --shadow: 0 4px 10px rgba(0,0,0,0.1);
}
body {
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--bg);
    color: var(--text);
    overflow-x: hidden;
}

/* ======================== HEADER & SIDEBAR ======================== */
header {
    height: 60px;
    background: var(--blue);
    color: white;
    display: flex;
    align-items: center;
    padding: 0 20px;
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 400;
    box-shadow: var(--shadow);
}
header h2 {
    font-size: 20px;
}
.menu-btn {
    font-size: 28px;
    cursor: pointer;
    margin-right: 20px;
    user-select: none;
}
.sidebar {
    width: 250px;
    height: 100%;
    background: var(--blue-dark);
    position: fixed;
    top: 0;
    left: -250px;
    padding-top: 60px;
    transition: left .3s;
    z-index: 999;
}
.sidebar.active {
    left: 0;
}
.sidebar a {
    display: flex;
    align-items: center;
    padding: 16px 24px;
    color: white;
    text-decoration: none;
    font-size: 16px;
    border-bottom: 1px solid rgba(255,255,255,.15);
}
.sidebar a i {
    margin-right: 10px;
    width: 20px;
}
.sidebar a:hover {
    background: #0369a1;
}

/* ======================== MAIN CONTENT ======================== */
main {
    padding: 20px;
    margin-top: 60px;
    margin-left: 0;
    transition: margin-left .3s;
    overflow-y: auto;
    min-height: calc(100vh - 60px);
}

.section {
    display: none;
    max-width: 1200px;
    margin: 0 auto;
}
.section.active {
    display: block;
}

/* ======================== PANELS & COMPONENTS ======================== */
.panel {
    padding: 20px;
    background: var(--white);
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
}
h3 {
    color: var(--blue);
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 2px solid var(--border);
    margin-bottom: 20px;
    font-size: 18px;
}
button.action-btn {
    padding: 10px 15px;
    background: var(--blue);
    border: none;
    color: white;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: background .2s;
}
button.action-btn:hover {
    background: var(--blue-dark);
}

/* ======================== FORMS & INPUTS ======================== */
.input-row {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}
.input-row input, .input-row select, textarea {
    padding: 10px;
    border-radius: 6px;
    border: 1px solid var(--border);
    flex: 1;
    font-size: 14px;
    min-width: 150px;
    box-sizing: border-box;
}
.input-row label {
    font-weight: 600;
    color: #333;
    display: block;
    margin-bottom: 5px;
    flex-basis: 100%;
}
.input-row .input-group {
    display: flex;
    flex-direction: column;
    flex: 1 1 200px;
}

textarea {
    min-height: 80px;
    resize: vertical;
    width: 100%;
}

/* ======================== TABLES ======================== */
table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    font-size: 14px;
}
th, td {
    padding: 12px;
    border: 1px solid var(--border);
    text-align: center;
}
th {
    background: var(--blue);
    color: white;
    font-weight: 600;
    position: sticky;
    top: 0;
}
tr:nth-child(even) {
    background: #f8f9fa;
}
tr:hover:not(:first-child) {
    background: #eef7ff;
}

/* ======================== ANALYTICS GRID ======================== */
.analytics-grid {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 20px;
}
.analytics-card {
    flex: 1;
    background: var(--white);
    padding: 20px;
    border-radius: 8px;
    box-shadow: var(--shadow);
    text-align: center;
    border-left: 5px solid var(--blue);
}
.analytics-card h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
    color: #6b7280;
    font-weight: 500;
}
.analytics-card .value {
    font-size: 28px;
    font-weight: 700;
    color: var(--blue-dark);
}

/* ======================== MAP & STATUS ======================== */
#map {
    width: 100%;
    height: 400px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: var(--shadow);
}
.arrived, .eta {
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 600;
    display: inline-block;
}
.arrived { background: #10b981; color: white; } /* Emerald Green */
.eta { background: #fef3c7; color: #92400e; } /* Amber/Yellow for ETA/Time */

/* ======================== ANNOUNCEMENTS & FEEDBACK ======================== */
#announcementList div, #feedbackList div {
    background: #f9fafb;
    border: 1px solid var(--border);
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 10px;
    line-height: 1.5;
}
#announcementList small, #feedbackList small {
    display: block;
    margin-top: 5px;
    color: #6b7280;
    font-size: 0.85em;
}

/* ======================== MODAL ======================== */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
    z-index: 1000;
}
.modal .panel {
    max-width: 800px;
    width: 90%;
    margin: auto;
    padding: 30px;
}
.modal .input-row {
    flex-direction: row;
    gap: 10px;
}
.arrival-row {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 20px;
    padding-top: 10px;
    border-top: 1px solid var(--border);
}
.arrival-row .input-group {
    flex: 1 1 150px;
}

/* ======================== FEEDBACK STARS ======================== */
#feedback .star {
    font-size: 24px;
    cursor: pointer;
    color: #ccc;
    transition: color 0.1s;
}
#feedback .star.selected {
    color: #fcd34d; /* Amber */
}

/* ======================== ACCOUNT SECTION ======================== */
.account-field {
    display:flex;
    gap:10px;
    align-items:center;
    margin-bottom:10px;
}
.account-field label {
    width:140px;
    font-weight:700;
    color:#333;
}
.account-field .value {
    flex:1;
    padding:10px;
    border-radius:6px;
    border:1px solid var(--border);
    background:#fff;
}
.small-muted {
    font-size:0.9em;color:#6b7280;margin-top:6px;
}

/* Responsive tweaks */
@media (max-width:900px){
    .analytics-grid{flex-direction:column}
}
</style>
</head>
<body>
<header>
<div class="menu-btn" id="menuBtn"><i class="fas fa-bars"></i></div>
<h2><i class="fas fa-bus"></i> Bus Tracker System</h2>
</header>

<div class="sidebar" id="sidebar">
<a onclick="showSection('home')"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
<a onclick="showSection('bus_management')"><i class="fas fa-route"></i> Bus Management</a>
<a onclick="showSection('announcements')"><i class="fas fa-bullhorn"></i> Announcements</a>
<a onclick="showSection('feedback')"><i class="fas fa-star"></i> Feedback</a>
<a onclick="showSection('account')"><i class="fas fa-user"></i> Account</a>
<a href="?action=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<main>
<div id="home" class="section active">
<div class="analytics-grid">
    <div class="analytics-card">
        <h4><i class="fas fa-bus"></i> Total Buses</h4>
        <div class="value"><?= $total_buses ?></div>
    </div>
    <div class="analytics-card" style="border-left: 5px solid #10b981;">
        <h4><i class="fas fa-road"></i> Active on Route</h4>
        <div class="value"><?= $active_buses ?></div>
    </div>
    <div class="analytics-card" style="border-left: 5px solid #f97316;">
        <h4><i class="fas fa-map-pin"></i> Total Terminals</h4>
        <div class="value"><?= $total_terminals ?></div>
    </div>
</div>
<div class="panel" style="padding: 0;">
    <h3 style="padding: 20px; margin-bottom: 0; border-bottom: none;"><i class="fas fa-map-marked-alt"></i> Live Bus Map</h3>
    <div id="map"></div>
</div>

<div class="panel">
<h3><i class="fas fa-list-alt"></i> Current Bus Status</h3>
<table>
<thead>
<tr><th>Plate</th><th>Company</th><th>Driver</th><th>Conductor</th>
<?php foreach($terminal_names_ordered as $name): ?>
<th>Stop <?= $name ?></th>
<?php endforeach; ?>
</tr>
</thead>
<tbody id="busTableHome"></tbody>
</table>
</div>
</div>

<div id="bus_management" class="section">
<div class="panel">
<h3><i class="fas fa-plus-circle"></i> Add New Bus</h3>
<form id="addBusForm">
<div class="input-row">
<input id="plate" placeholder="Plate Number (e.g., AAB-1234)" required>
<input id="driver" placeholder="Driver Name" required>
<input id="conductor" placeholder="Conductor Name" required>
<select id="company" required>
<option value="">Select Company</option>
<option value="Ceres">Ceres</option>
<option value="Partas">Partas</option>
<option value="Roro">Roro</option>
</select>
<select id="terminal" required>
<option value="">Initial Terminal</option>
<?php foreach($terminal_names_ordered as $name): ?>
<option value="<?= $name ?>"><?= $name ?></option>
<?php endforeach; ?>
</select>
<select id="status" required>
<option value="Active">Active (On Route)</option>
<option value="Inactive">Inactive (Maintenance)</option>
</select>
</div>
<br>
<button class="action-btn" type="submit"><i class="fas fa-save"></i> Add Bus</button>
</form>
</div>
<div class="panel">
<h3><i class="fas fa-table"></i> Bus Management Table</h3>
<table>
<thead>
<tr>
<th>Plate</th>
<th>Company</th>
<th>Driver</th>
<th>Conductor</th>
<th>Current Terminal</th>
<th>Status</th>
<th>Arrival Times</th>
<th>Action</th>
</tr>
</thead>
<tbody id="busTable"></tbody>
</table>
</div>
</div>

<div id="editModal" class="modal">
<div class="panel">
<h3><i class="fas fa-edit"></i> Edit Bus Details</h3>
<div class="input-row">
    <div class="input-group"><label for="edit_plate">Plate Number:</label><input id="edit_plate" disabled></div>
    <div class="input-group"><label for="edit_driver">Driver Name:</label><input id="edit_driver" placeholder="Driver Name"></div>
    <div class="input-group"><label for="edit_conductor">Conductor Name:</label><input id="edit_conductor" placeholder="Conductor Name"></div>
    <div class="input-group"><label for="edit_company">Company:</label>
        <select id="edit_company" required>
            <option value="">Select Company</option>
            <option value="Ceres">Ceres</option>
            <option value="Partas">Partas</option>
            <option value="Roro">Roro</option>
        </select>
    </div>
    <div class="input-group"><label for="edit_terminal">Current Terminal (Location):</label>
        <select id="edit_terminal" required>
            <option value="">Select Terminal</option>
            <?php foreach($terminal_names_ordered as $name): ?>
            <option value="<?= $name ?>"><?= $name ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="input-group"><label for="edit_status">Status:</label>
        <select id="edit_status">
            <option value="Active">Active (On Route)</option>
            <option value="Arrived">Arrived</option>
            <option value="Inactive">Inactive (Maintenance)</option>
        </select>
    </div>
</div>

<div class="arrival-row">
    <label style="flex-basis: 100%;">Manual Arrival Time Editing (<i class="fas fa-exclamation-triangle" style="color:#f97316;"></i> Use format YYYY-MM-DD HH:MM if manually typing):</label>
    <?php foreach($terminal_names_ordered as $index => $name): ?>
        <div class="input-group">
            <label for="edit_arrival_<?= $index+1 ?>"><?= $name ?> Arrival:</label>
            <input type="datetime-local" id="edit_arrival_<?= $index+1 ?>" data-db-col="arrival_<?= $index+1 ?>">
        </div>
    <?php endforeach; ?>
</div>
<br>
<div style="margin-top:10px; text-align:right;">
<button type="button" onclick="closeEdit()"><i class="fas fa-times"></i> Cancel</button>
<button class="action-btn" id="btnSaveEdit"><i class="fas fa-floppy-disk"></i> Save Changes</button>
<button class="action-btn" onclick="confirmArrival(currentEdit.id,document.getElementById('edit_terminal').value)"><i class="fas fa-check-circle"></i> Confirm Arrived Now</button>
</div>
</div>
</div>

<div id="announcements" class="section">
<div class="panel">
<h3><i class="fas fa-bullhorn"></i> Create Announcement</h3>
<form id="announcementForm">
<textarea id="announcementText" placeholder="Type important public announcement here..." required></textarea>
<br>
<button class="action-btn"><i class="fas fa-paper-plane"></i> Post Announcement</button>
</form>
</div>
<div class="panel">
<h3><i class="fas fa-list"></i> Past Announcements</h3>
<div id="announcementList"></div>
</div>
</div>

<div id="feedback" class="section">
<div class="panel">
<h3><i class="fas fa-comment-dots"></i> Submit Admin Feedback (Internal)</h3>
<div style="margin-bottom: 15px;">
<span class="star" onclick="setStars(1)">★</span>
<span class="star" onclick="setStars(2)">★</span>
<span class="star" onclick="setStars(3)">★</span>
<span class="star" onclick="setStars(4)">★</span>
<span class="star" onclick="setStars(5)">★</span>
</div>
<form id="feedbackForm">
<textarea id="feedbackText" placeholder="Your message about the system or service..." required></textarea>
<br>
<button class="action-btn"><i class="fas fa-upload"></i> Submit</button>
</form>
</div>
<div class="panel">
<h3><i class="fas fa-users"></i> User Feedback Received</h3>
<div id="feedbackList"></div>
</div>
</div>

<!-- ================= ACCOUNT SECTION ================ -->
<div id="account" class="section">
<div class="panel">
<h3><i class="fas fa-user"></i> Account Information</h3>

<div class="account-field">
    <label>Name</label>
    <div class="value" id="acc_name"><?= htmlspecialchars($admin_name) ?></div>
</div>
<div class="account-field">
    <label>Address</label>
    <div class="value" id="acc_address"><?= htmlspecialchars($admin_address) ?></div>
</div>
<div class="account-field">
    <label>Email</label>
    <div class="value" id="acc_email"><?= htmlspecialchars($admin_email) ?></div>
</div>
<div class="account-field">
    <label>Contact</label>
    <div class="value" id="acc_contact"><?= htmlspecialchars($admin_contact) ?></div>
</div>

<div style="margin-top:12px;">
    <button class="action-btn" id="btnEditAccount" onclick="openAccountEdit()"><i class="fas fa-edit"></i> Edit Account</button>
    <button class="action-btn" id="btnSaveAccount" style="display:none;" onclick="saveAccount()"><i class="fas fa-save"></i> Save</button>
    <button style="margin-left:8px;" onclick="showSection('home')">Back to Dashboard</button>
</div>

<div id="accountEditForm" style="display:none; margin-top:20px;">
    <div class="input-row">
        <div class="input-group"><label for="input_acc_name">Name</label><input id="input_acc_name" placeholder="Full Name" /></div>
        <div class="input-group"><label for="input_acc_email">Email</label><input id="input_acc_email" placeholder="Email" /></div>
    </div>
    <div class="input-row" style="margin-top:10px;">
        <div class="input-group"><label for="input_acc_address">Address</label><input id="input_acc_address" placeholder="Address" /></div>
        <div class="input-group"><label for="input_acc_contact">Contact</label><input id="input_acc_contact" placeholder="Contact Number" /></div>
    </div>
    <div style="margin-top:12px;">
        <button class="action-btn" onclick="saveAccount()"><i class="fas fa-save"></i> Save Changes</button>
        <button style="margin-left:8px;" onclick="cancelAccountEdit()">Cancel</button>
    </div>
</div>

<div class="small-muted">Note: this account data updates the current session only (no database update). If you want this saved in the DB, I can add persistence to your `users` table.</div>
</div>
</div>

</main>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
const menuBtn=document.getElementById('menuBtn'), sidebar=document.getElementById('sidebar');
menuBtn.onclick=()=>{
    sidebar.classList.toggle('active');
};

function showSection(id){
    document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
    const el=document.getElementById(id);
    if(el) el.classList.add('active');
    sidebar.classList.remove('active');
    if (id === 'home' || id === 'bus_management') {
        // map might be undefined until created; safe-guard
        try{ map.invalidateSize(); }catch(e){}
    }
}

// Initialize map
const map=L.map('map').setView([13.2,120.75],9);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
const terminalCoords=<?= json_encode($terminals) ?>;

// Define the ordered list of terminal names and their corresponding DB columns
const TERMINAL_NAMES = <?= json_encode($terminal_names_ordered) ?>;
const ARRIVAL_COLUMNS = ['arrival_1', 'arrival_2', 'arrival_3', 'arrival_4', 'arrival_5'];

let markers={};

// Helper function to format SQL timestamp (YYYY-MM-DD HH:MM:SS) to display
function formatTime(timestamp) {
    if (!timestamp || timestamp === '0000-00-00 00:00:00') return '-';
    try {
        return new Date(timestamp).toLocaleString('en-US', {
            month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
        }).replace(',', '');
    } catch (e) {
        return '-';
    }
}

// Helper function to format SQL timestamp to HTML datetime-local input format (YYYY-MM-DDTHH:MM)
function formatToDateTimeLocal(timestamp) {
    if (!timestamp || timestamp === '0000-00-00 00:00:00') return '';
    try {
        const date = new Date(timestamp);
        const pad = (num) => (num < 10 ? '0' : '') + num;
        const year = date.getFullYear();
        const month = pad(date.getMonth() + 1);
        const day = pad(date.getDate());
        const hour = pad(date.getHours());
        const minute = pad(date.getMinutes());
        return `${year}-${month}-${day}T${hour}:${minute}`;
    } catch (e) {
        return '';
    }
}

// Helper function to format HTML datetime-local input value to SQL timestamp (YYYY-MM-DD HH:MM:SS)
function formatToSQLTimestamp(datetimeLocal) {
    if (!datetimeLocal) return '0000-00-00 00:00:00';
    return datetimeLocal.replace('T', ' ') + ':00';
}

function loadBuses(){
    fetch("?action=getBuses").then(r=>r.json()).then(data=>{
        let rows="", rowsHome="";
        for(let key in markers) try{ map.removeLayer(markers[key]); }catch(e){}
        markers={};

        data.forEach(b=>{
            let timesHome="";

            // 1. Populate HOME table (Bus List)
            ARRIVAL_COLUMNS.forEach(col => {
                timesHome += `<td><span class="eta">${formatTime(b[col])}</span></td>`;
            });

            // 2. Populate BUS MANAGEMENT table
            let arrivalTimes = ARRIVAL_COLUMNS.map((col, i) => {
                const terminalName = TERMINAL_NAMES[i];
                const time = formatTime(b[col]);
                const statusClass = time !== '-' ? 'arrived' : 'eta';
                return `<div>${terminalName}: <span class="${statusClass}">${time}</span></div>`;
            }).join('');

            rows+=`<tr>
<td>${b.plate}</td><td>${b.company}</td><td>${b.driver_name}</td><td>${b.conductor_name}</td>
<td>${b.terminal}</td><td><span class="${b.status === 'Arrived' ? 'arrived' : 'eta'}">${b.status}</span></td><td>${arrivalTimes}</td>
<td>
<button class="action-btn" onclick='openEdit(${JSON.stringify(b)})'><i class="fas fa-edit"></i> Edit</button>
<button class="action-btn" style="background:#dc2626;" onclick="deleteBus(${b.id})"><i class="fas fa-trash-alt"></i> Delete</button>
</td></tr>`;

            rowsHome+=`<tr>
<td>${b.plate}</td><td>${b.company}</td><td>${b.driver_name}</td><td>${b.conductor_name}</td>${timesHome}</tr>`;

            if(b.lat && b.lng) markers[b.id]=L.marker([b.lat,b.lng]).addTo(map).bindPopup(`${b.plate} (${b.company})<br>Terminal: ${b.terminal}`);
        });
        document.getElementById('busTable').innerHTML=rows;
        document.getElementById('busTableHome').innerHTML=rowsHome;
    });
}
loadBuses();
setInterval(loadBuses,30000);

// addBus
document.getElementById('addBusForm').onsubmit=function(e){
    e.preventDefault();
    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({
        action:'addBus',
        plate:document.getElementById('plate').value,
        driver:document.getElementById('driver').value,
        conductor:document.getElementById('conductor').value,
        company:document.getElementById('company').value,
        terminal:document.getElementById('terminal').value,
        status:document.getElementById('status').value
    })}).then(r=>r.json()).then(r=>{
        if(r.success) {
            alert('Bus added successfully!');
            document.getElementById('addBusForm').reset();
            loadBuses();
        } else {
            alert('Error adding bus: ' + r.message);
        }
    });
};

// deleteBus
function deleteBus(id){
    if(confirm('Are you sure you want to delete this bus?')) {
        fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'deleteBus',id})})
        .then(()=>{ alert('Bus deleted.'); loadBuses(); });
    }
}

// edit modal
let currentEdit={};
function openEdit(bus){
    currentEdit=bus;
    document.getElementById('edit_plate').value=bus.plate;
    document.getElementById('edit_driver').value=bus.driver_name;
    document.getElementById('edit_conductor').value=bus.conductor_name;
    document.getElementById('edit_company').value=bus.company;
    document.getElementById('edit_terminal').value=bus.terminal;
    document.getElementById('edit_status').value=bus.status;

    // Populate Arrival Time fields
    ARRIVAL_COLUMNS.forEach((col, index) => {
        const inputId = `edit_${col}`;
        const timestamp = bus[col];
        document.getElementById(inputId).value = formatToDateTimeLocal(timestamp);
    });

    document.getElementById('editModal').style.display='flex';
}
function closeEdit(){ document.getElementById('editModal').style.display='none'; }

// save edit
document.getElementById('btnSaveEdit').onclick=function(){
    let data={
        action:'updateBus',
        id:currentEdit.id,
        driver:document.getElementById('edit_driver').value,
        conductor:document.getElementById('edit_conductor').value,
        company:document.getElementById('edit_company').value,
        terminal:document.getElementById('edit_terminal').value
    };

    ARRIVAL_COLUMNS.forEach((col, index) => {
        const inputId = `edit_${col}`;
        data[col] = formatToSQLTimestamp(document.getElementById(inputId).value);
    });

    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)})
    .then(r=>r.json()).then(r=>{
        if(r.success) {
            alert('Bus updated successfully!');
            loadBuses();
            closeEdit();
        } else {
            alert('Error updating bus: ' + r.message);
        }
    });
};

// confirm arrival
function confirmArrival(id,terminal){
    let currentTerminal = document.getElementById('edit_terminal')?.value || terminal;

    if(!currentTerminal) { alert('Please select a terminal to confirm arrival.'); return; }

    if(!confirm(`Confirm arrival of Bus ID ${id} at ${currentTerminal} NOW? This will override the manual time for this terminal.`)){
        return;
    }

    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'confirmArrival',id,terminal:currentTerminal})})
    .then(()=>{ alert(`Arrival confirmed at ${currentTerminal}.`); loadBuses(); closeEdit(); });
}

// announcements
document.getElementById('announcementForm').onsubmit=function(e){
    e.preventDefault();
    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({
        action:'addAnnouncement',text:document.getElementById('announcementText').value
    })}).then(r=>r.json()).then(r=>{
        if(r.success) {
            alert('Announcement posted and users notified!');
            document.getElementById('announcementText').value='';
            loadAnnouncements();
        } else {
            alert('Error posting announcement.');
        }
    });
};
function loadAnnouncements(){
    fetch("?action=getAnnouncements").then(r=>r.json()).then(data=>{
        let html=data.map(a=>`<div><i class="fas fa-comment-dots"></i> ${a.text} <small>${formatTime(a.created_at)}</small></div>`).join('');
        document.getElementById('announcementList').innerHTML=html;
    });
}
loadAnnouncements();

// feedback
let stars=0;
function setStars(n){
    stars=n;
    document.querySelectorAll('#feedback .star').forEach((s,i)=>s.classList.toggle('selected',i<stars));
}
document.getElementById('feedbackForm').onsubmit=function(e){
    e.preventDefault();
    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({
        action:'addFeedback',text:document.getElementById('feedbackText').value,stars
    })}).then(r=>r.json()).then(r=>{
        if(r.success) {
            alert('Feedback submitted. Thank you!');
            document.getElementById('feedbackText').value='';
            stars=0;
            setStars(0);
            loadFeedback();
        } else {
            alert('Error submitting feedback.');
        }
    });
};
function loadFeedback(){
    fetch("?action=getFeedback").then(r=>r.json()).then(data=>{
        let html=data.map(f=>`<div><strong>${f.user_name || 'Anonymous'}:</strong> ${'★'.repeat(f.rating)} <br>${f.comment} <small>${formatTime(f.created_at)}</small></div>`).join('');
        document.getElementById('feedbackList').innerHTML=html;
    });
}
loadFeedback();

// ================= ACCOUNT FUNCTIONS =================
function openAccountEdit(){
    // populate inputs with current values
    document.getElementById('input_acc_name').value = document.getElementById('acc_name').innerText.trim();
    document.getElementById('input_acc_email').value = document.getElementById('acc_email').innerText.trim();
    document.getElementById('input_acc_address').value = document.getElementById('acc_address').innerText.trim();
    document.getElementById('input_acc_contact').value = document.getElementById('acc_contact').innerText.trim();

    document.getElementById('accountEditForm').style.display = 'block';
    document.getElementById('btnEditAccount').style.display = 'none';
    document.getElementById('btnSaveAccount').style.display = 'inline-block';
}
function cancelAccountEdit(){
    document.getElementById('accountEditForm').style.display = 'none';
    document.getElementById('btnEditAccount').style.display = 'inline-block';
    document.getElementById('btnSaveAccount').style.display = 'none';
}
function saveAccount(){
    const name = document.getElementById('input_acc_name').value.trim();
    const email = document.getElementById('input_acc_email').value.trim();
    const address = document.getElementById('input_acc_address').value.trim();
    const contact = document.getElementById('input_acc_contact').value.trim();

    fetch("",{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({
        action:'updateAccount',
        name, email, address, contact























        
    })}).then(r=>r.json()).then(resp=>{
        if(resp.success){
            // update visible fields
            document.getElementById('acc_name').innerText = resp.account.name;
            document.getElementById('acc_email').innerText = resp.account.email;
            document.getElementById('acc_address').innerText = resp.account.address;
            document.getElementById('acc_contact').innerText = resp.account.contact;

            cancelAccountEdit();
            alert('Account updated (session).');
        } else {
            alert('Failed to update account.');
        }
    });
}
</script>
</body>
</html>
