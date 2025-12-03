<?php
session_start();
$host="localhost"; $user="root"; $pass=""; $db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$res=$conn->query("SELECT * FROM buses ORDER BY company,name,plate");
$buses=[]; while($row=$res->fetch_assoc()) $buses[]=$row;

$terminals = ['Mamburao','San Jose','Abra','Sablayan','Santa Cruz'];
?>
<!DOCTYPE html>
<html>
<head>
<title>Dispatcher Panel</title>
<style>
body{font-family:Arial;background:#f4f4f4;padding:20px;}
.container{background:white;padding:15px;border-radius:8px;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
th,td{border:1px solid #ccc;padding:6px;text-align:center;}
button{padding:5px 10px;border:none;border-radius:5px;cursor:pointer;}
.arrive{background:#16a34a;color:white;}
.depart{background:#dc2626;color:white;}
select{padding:4px;}
</style>
</head>
<body>
<div class="container">
<h2>Dispatcher Dashboard</h2>

<table>
<tr>

<th>Plate</th>
<th>Company</th>
<th>Select Terminal</th>
<th>Action</th>
</tr>
<?php foreach($buses as $b): ?>
<tr>

<td><?= $b['plate'] ?></td>
<td><?= $b['company'] ?></td>
<td>
<select id="terminal_<?= $b['plate'] ?>">
<option value="">--Select--</option>
<?php foreach($terminals as $t): ?>
<option value="<?= $t ?>"><?= $t ?></option>
<?php endforeach; ?>
</select>
</td>
<td>
<button class="arrive" onclick="logAction('<?= $b['plate'] ?>','Arrived')">Arrived</button>
<button class="depart" onclick="logAction('<?= $b['plate'] ?>','Departed')">Departed</button>
</td>
</tr>
<?php endforeach; ?>
</table>
</div>

<script>
function logAction(plate,action){
    const terminal = document.getElementById("terminal_"+plate).value;
    if(!terminal){ alert("⚠ Please choose a terminal first!"); return; }

    fetch("log_bus_action.php",{
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded"},
        body: new URLSearchParams({ plate: plate, action: action, terminal: terminal })
    })
    .then(res=>res.text())
    .then(res=>{ alert(res); });
}
</script>
</body>
</html>