<?php
session_start();

// ================== DB CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$db = "siaproj_driver";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ================== HANDLE ADD BUS ==================
if(isset($_POST['add_bus'])){
    $name = $_POST['name'];
    $plate = $_POST['plate'];
    $driver = $_POST['driver'];
    $conductor = $_POST['conductor'];
    $company = $_POST['company'];
    $status = $_POST['status'];
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];
    $passengers = $_POST['passengers'];
    $location = $_POST['location'];
    $terminal = $_POST['terminal'];
    $arrival_1 = $_POST['arrival_1'];
    $arrival_2 = $_POST['arrival_2'];
    $arrival_3 = $_POST['arrival_3'];
    $arrival_4 = $_POST['arrival_4'];
    $arrival_5 = $_POST['arrival_5'];
    $route_status = $_POST['route_status'];

    $stmt = $conn->prepare("INSERT INTO buses (name, plate, driver, conductor, company, status, lat, lng, passengers, location, terminal, arrival_1, arrival_2, arrival_3, arrival_4, arrival_5, route_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssddissssssss",
        $name, $plate, $driver, $conductor, $company, $status,
        $lat, $lng, $passengers, $location, $terminal,
        $arrival_1, $arrival_2, $arrival_3, $arrival_4, $arrival_5, $route_status
    );
    $stmt->execute();
    $stmt->close();
    header("Location: bus_management.php");
    exit;
}

// ================== FETCH BUSES ==================
$buses = [];
$result = $conn->query("SELECT * FROM buses");
while($row = $result->fetch_assoc()){
    $buses[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bus Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { font-family: Arial; margin:0; padding:0; }
.sidebar { width:200px; background:#333; color:#fff; position:fixed; height:100%; padding-top:20px; }
.sidebar a { display:block; color:#fff; padding:10px; text-decoration:none; }
.sidebar a:hover { background:#575757; }
.main { margin-left:210px; padding:20px; }
table { width:100%; border-collapse: collapse; margin-top:20px; }
table, th, td { border:1px solid #ccc; }
th, td { padding:10px; text-align:left; }
button { padding:5px 10px; margin:2px; }
.modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); justify-content:center; align-items:center; }
.modal-content { background:#fff; padding:20px; width:500px; border-radius:5px; }
.modal.show { display:flex; }
</style>
</head>
<body>

<div class="sidebar">
  <a href="dashboard.php">🏠 Home</a>
  <a href="bus_management.php">🚌 Bus Management</a>
  <a href="announcements.php">📢 Announcements</a>
  <a href="feedback.php">⭐ Feedback</a>
</div>

<div class="main">
    <h2>Bus Management</h2>
    <button onclick="document.getElementById('addModal').classList.add('show')">Add Bus</button>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Plate</th>
            <th>Driver</th>
            <th>Conductor</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php foreach($buses as $bus): ?>
        <tr>
            <td><?= $bus['id'] ?></td>
            <td><?= $bus['name'] ?></td>
            <td><?= $bus['plate'] ?></td>
            <td><?= $bus['driver_name'] ?></td>
            <td><?= $bus['conductor_name'] ?></td>
            <td><?= $bus['status'] ?></td>
            <td>
                <!-- You can later add edit/delete functions here -->
                <button>Edit</button>
                <button>Delete</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- Add Bus Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <h3>Add Bus</h3>
        <form method="POST">
            <input type="text" name="name" placeholder="Bus Name" required><br><br>
            <input type="text" name="plate" placeholder="Plate Number" required><br><br>
            <input type="text" name="driver" placeholder="Driver" required><br><br>
            <input type="text" name="conductor" placeholder="Conductor" required><br><br>
            <input type="text" name="company" placeholder="Company" required><br><br>
            <input type="text" name="status" placeholder="Status" required><br><br>
            <input type="number" step="0.0001" name="lat" placeholder="Latitude"><br><br>
            <input type="number" step="0.0001" name="lng" placeholder="Longitude"><br><br>
            <input type="number" name="passengers" placeholder="Passengers"><br><br>
            <input type="text" name="location" placeholder="Location"><br><br>
            <input type="text" name="terminal" placeholder="Terminal"><br><br>
            <input type="text" name="arrival_1" placeholder="Arrival 1"><br><br>
            <input type="text" name="arrival_2" placeholder="Arrival 2"><br><br>
            <input type="text" name="arrival_3" placeholder="Arrival 3"><br><br>
            <input type="text" name="arrival_4" placeholder="Arrival 4"><br><br>
            <input type="text" name="arrival_5" placeholder="Arrival 5"><br><br>
            <input type="text" name="route_status" placeholder="Route Status"><br><br>
            <button type="submit" name="add_bus">Add Bus</button>
            <button type="button" onclick="document.getElementById('addModal').classList.remove('show')">Cancel</button>
        </form>
    </div>
</div>

</body>
</html>
