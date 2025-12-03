<?php
session_start();
$user_id = $_SESSION['user_id'] ?? 1;

// ================== DB CONNECTION (Keep this for initial terminal list and notifications) ==================
$host="localhost";
$user="root";
$pass="";
$db="siaproj_driver";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);


// ================== FETCH USER NOTIFICATIONS (This can remain here) ==================
$notif_res = $conn->prepare("SELECT * FROM user_notifications WHERE user_id=? ORDER BY created_at DESC");
$notif_res->bind_param("i", $user_id);
$notif_res->execute();
$notifications = $notif_res->get_result()->fetch_all(MYSQLI_ASSOC);

// unread count
$notif_count = 0;
foreach($notifications as $n){
    if($n['is_read'] == 0) $notif_count++;
}

// ================== TERMINALS (Keep for initial HTML generation) ==================
$terminals = [
    ['id'=>1, 'name'=>'Abra','lat'=>13.466401146872807,'lng'=>120.77242420977359],
    ['id'=>2, 'name'=>'Mamburao','lat'=>13.215887331811114,'lng'=>120.60138703703295],
    ['id'=>3, 'name'=>'Santa Cruz','lat'=>13.073926508340579,'lng'=>120.72212467007117],
    ['id'=>4, 'name'=>'Sablayan','lat'=>12.837448908789609,'lng'=>120.78276203702501],
    ['id'=>5, 'name'=>'San Jose','lat'=>12.361310788455379,'lng'=>121.05916843701544],
];
// Note: Travel times and the main bus list are now fetched via AJAX/fetch_bus_data.php

$conn->close();



?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bus Tracker | User Dashboard</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ======================== BASE STYLES ======================== */
body {margin:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#e6f0fa; display:flex; flex-direction:column; height:100vh;}
header {height:60px; background:#0ea5e9; color:white; display:flex; align-items:center; padding:0 20px; position:fixed; top:0; left:0; right:0; z-index:500; box-shadow:0 2px 6px rgba(0,0,0,0.2);}
header h2 {margin:0; font-size:22px;}
.menu-btn {font-size:26px;cursor:pointer;margin-right:15px;}
.sidebar {width:230px;height:100%;background:#0ea5e9;position:fixed;top:0;left:-250px;padding-top:70px;transition:.3s;z-index:600;box-shadow:2px 0 8px rgba(0,0,0,0.3);}
.sidebar.active {left:0;}
.sidebar a {display:block;padding:15px 20px;font-size:17px;border-bottom:1px solid #0284c7;color:white;text-decoration:none;transition:.2s;}
.sidebar a:hover {background:#0284c7;}
main {margin-top:60px;margin-left:0;flex:1;display:flex;flex-direction:column;padding:15px; overflow-y:auto;} /* Added overflow-y:auto for main content */

/* ======================== PANEL & FILTERS ======================== */
.panel {padding:15px;background:white;border-radius:10px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:15px;margin-bottom:10px;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.panel label {font-weight:600; color:#0ea5e9;}
select.route-select, button.map-toggle-btn {padding:10px 15px;border:1px solid #ccc;border-radius:6px;cursor:pointer;background:white;color:#333;font-weight:500;min-width:150px;}

/* ======================== TABLE STYLING (DESKTOP) ======================== */
.table-container {flex-basis:auto; max-height:40%; overflow-y:auto;background:white;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1);margin-bottom:10px;}
table {width:100%;border-collapse:collapse;table-layout:fixed;font-size:16px;}
th,td {border-bottom:1px solid #eee;padding:12px 10px;text-align:center;word-wrap:break-word;}
th {background:#0ea5e9;color:white;position:sticky;top:0;z-index:1;}
tr:nth-child(even) {background:#f8faff;}
/* Custom styles for displaying multiple ETAs */
.eta-badge{display:inline-block;padding:6px 10px;border-radius:15px;background:#dbeafe;color:#1e40af;font-weight:bold;font-size:13px; white-space: nowrap;} 
.arrived-badge{background:#22c55e;color:white;}
button.track-btn{padding:6px 12px;background:#16a34a;color:white;border:none;border-radius:6px;cursor:pointer;font-weight:bold;transition:.2s;}
button.track-btn:hover{background:#15803d;}
td:before { /* Hide data labels in desktop view */
    display: none;
}

/* ======================== MAP STYLING ======================== */
#map {flex:1;width:100%;border-radius:10px;transition: all 0.3s ease;min-height:300px;}
#map.expanded {position:fixed;top:0;left:0;width:100%;height:100%;z-index:1000;border-radius:0;margin-top:0;}
#map.expanded ~ header {display: none;}
.bus-icon-style {border-radius:50%;border:3px solid white;box-shadow:0 0 5px rgba(0,0,0,0.5);}

/* ======================== MOBILE MEDIA QUERY (Less than 768px) ======================== */
@media (max-width: 768px) {
    /* PANEL / FILTERS STACK */
    .panel {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }
    .panel > div {
        display: flex;
        flex-direction: column;
        width: 100%;
    }
    select.route-select, button.map-toggle-btn {
        width: 100%;
        min-width: unset;
        margin-top: 5px; /* Space between label and select/button */
    }

    /* RESPONSIVE TABLE (CARD VIEW) */
    .table-container {
        max-height: 50vh; /* Give more height to the table list on mobile */
    }
    table {
        border: none;
        font-size: 14px;
        table-layout: auto; /* Allow content to adjust */
    }
    thead {
        display: none; /* Hide table headers (titles) */
    }
    tr {
        display: block; /* Treat row as a block/card */
        margin-bottom: 10px;
        border: 1px solid #ccc;
        border-radius: 8px;
        background: white;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    tr:nth-child(even) {
        background: white; /* Remove zebra striping for cleaner card look */
    }
    td {
        border-bottom: 1px dotted #ccc;
        display: flex; /* Treat cell as a flex item */
        justify-content: space-between;
        align-items: center;
        text-align: right;
        padding: 8px 15px;
        word-wrap: break-word;
    }
    td:last-child {
        border-bottom: 0; /* Remove border from the last cell in the card */
    }
    td:before { /* Add data labels using CSS content and data-label attribute */
        content: attr(data-label);
        float: left;
        font-weight: bold;
        color: #333;
        text-align: left;
    }
    
    /* Crucial CSS for All ETA column on mobile to stack the list */
    td[data-label="All ETA"] {
        display: block;
        text-align: left;
        align-items: flex-start;
        flex-direction: column;
    }
    td[data-label="All ETA"]:before {
        float: none;
        margin-bottom: 5px;
    }
}
</style>
</head>
<body>

<header>
    <div class="menu-btn" onclick="toggleMenu()">☰</div>
    <h2><i class="fas fa-route"></i> Bus Tracker</h2>
</header>

<div class="sidebar" id="sidebar">
    <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="user_notification.php"><i class="fas fa-bell"></i> Notifications (<?= $notif_count ?>)</a>
    <a href="user_feedback.php"><i class="fas fa-star"></i> Feedback</a>
    <a href="account.php"><i class="fas fa-user-circle"></i> Account</a>
    <a href="loginform.php?logout=1"><i class="fas fa-sign-out-alt"></i> Log Out</a>
</div>

<main>
    <div class="panel">
        <div>
            <label for="terminalFilter"><i class="fas fa-map-marker-alt"></i> Destination:</label>
            <select id="terminalFilter" onchange="refreshTable()" class="route-select">
                <option value="">All Routes (All Destinations)</option>
                <?php foreach($terminals as $t): ?>
                    <option value="<?= $t['name'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
             <label for="companyFilter"><i class="fas fa-building"></i> Company:</label>
             <select id="companyFilter" onchange="refreshTable()" class="route-select">
                 <option value="">All Companies</option>
                 <option value="Ceres">Ceres</option>
                 <option value="Roro">Roro</option>
                 <option value="Partas">Partas</option>
             </select>
        </div>
        <button class="map-toggle-btn" onclick="toggleMapExpansion()"><i class="fas fa-expand-alt"></i> Toggle Map</button>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-building"></i> Company</th>
                    <th><i class="fas fa-id-badge"></i> Plate</th>
                    <th><i class="fas fa-bus"></i> Last Stop / Status</th>
                    <th><i class="fas fa-clock"></i> All ETA</th> 
                    <th><i class="fas fa-map-pin"></i> Track</th>
                </tr>
            </thead>
            <tbody id="busTableBody">
                 <tr><td colspan="5" style="text-align:center;">Loading bus data...</td></tr>
             </tbody>
        </table>
    </div>
    
    <div id="map"></div>
</main>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
// Global variables for data (will be populated by AJAX)
let BUS_LIST = [];
let TERMINALS = <?= json_encode($terminals) ?>; // Initial terminals list from PHP
let TRAVEL_TIMES = {};

var map = L.map('map').setView([13.2,120.75],9);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

var terminalMarkers = {};
var busMarkers = {};

// Add Terminal Markers (This only needs to run once)
TERMINALS.forEach(t => { 
    const latlng = [parseFloat(t.lat), parseFloat(t.lng)];
    terminalMarkers[t.name] = L.marker(latlng, {
        icon: L.divIcon({
            html: `<i class="fas fa-map-marker-alt" style="color:#e74c3c; font-size:30px;"></i>`,
            className: '', iconSize: [30, 30], iconAnchor: [15, 30]
        })
    }).bindPopup(`<b>Terminal:</b> ${t.name}`).addTo(map);
});

function getBusColor(company){
    company = company.toLowerCase();
    if(company.includes("ceres")) return "#0ea5e9";
    if(company.includes("partas")) return "#60a5fa";
    if(company.includes("roro")) return "#16a34a";
    return "#047857";
}

function getOffsetPosition(latlng,index,total){
    if(total===1) return latlng;
    const radius = 0.0008;
    const angle = (2*Math.PI/total)*index;
    return [latlng[0]+radius*Math.cos(angle), latlng[1]+radius*Math.sin(angle)];
}

function updateBusMarkers(filteredBuses){
    // Remove all existing bus markers
    for(const plate in busMarkers) map.removeLayer(busMarkers[plate]);
    busMarkers={};

    const grouped = {};
    filteredBuses.forEach(bus=>{
        let latest = TERMINALS[0].name;
        // Find the latest recorded terminal
        for(let i=TERMINALS.length-1;i>=0;i--){
            if(bus[`arrival_${i+1}`] && bus[`arrival_${i+1}`]!=="0000-00-00 00:00:00"){
                latest = TERMINALS[i].name; break;
            }
        }
        if(!grouped[latest]) grouped[latest]=[];
        grouped[latest].push(bus);
    });

    for(const terminal in grouped){
        const busesAtTerminal = grouped[terminal];
        const basePos = TERMINALS.find(t=>t.name===terminal);
        if(!basePos) continue;

        busesAtTerminal.forEach((bus,index)=>{
            // Apply offset for stacked buses
            const pos = getOffsetPosition([parseFloat(basePos.lat), parseFloat(basePos.lng)], index, busesAtTerminal.length);
            const iconSize = 35;
            const color = getBusColor(bus.company);

            const icon = L.divIcon({
                html:`<div class="bus-icon-style" style="background:${color}; width:${iconSize}px; height:${iconSize}px; line-height:${iconSize}px; text-align:center; color:white; font-weight:bold; font-size:14px;">
                      ${bus.plate.substring(0,3)}
                      </div>`,
                className:'', iconSize:[iconSize,iconSize], iconAnchor:[iconSize/2, iconSize/2]
            });
            const marker = L.marker(pos,{icon}).bindPopup(`<b>${bus.plate}</b><br>${bus.company}<br>Currently at: ${terminal}`);
            marker.addTo(map);
            busMarkers[bus.plate]=marker;
        });
    }
}

function toggleMenu(){document.getElementById("sidebar").classList.toggle("active");}

function toggleMapExpansion(){
    const mapDiv = document.getElementById('map');
    mapDiv.classList.toggle('expanded');
    setTimeout(()=>map.invalidateSize(), 300);
}

// =======================================================
// ETA CALCULATION (Uses the dynamically fetched TRAVEL_TIMES)
// =======================================================
function calculateAllETAs(bus, latestTerminal, isFinal) {
    const routeOrder = TERMINALS.map(t => t.name);
    const startIndex = routeOrder.indexOf(latestTerminal);

    if (isFinal || startIndex === -1) return [];

    const allETAs = [];
    let cumulativeMinutes = 0;
    
    // Use current time as start time if no arrival time is recorded (e.g., first stop)
    let startTime = new Date();
    if(bus[`arrival_${startIndex + 1}`] && bus[`arrival_${startIndex + 1}`] !== "0000-00-00 00:00:00"){
        startTime = new Date(bus[`arrival_${startIndex + 1}`]);
    } 

    for (let i = startIndex + 1; i < routeOrder.length; i++) {
        const from = routeOrder[i - 1];
        const to = routeOrder[i];
        
        // Use dynamically loaded TRAVEL_TIMES
        cumulativeMinutes += TRAVEL_TIMES[from + '->' + to] || 0;
        
        const eta = new Date(startTime.getTime());
        eta.setMinutes(eta.getMinutes() + cumulativeMinutes);

        allETAs.push({
            terminal: to,
            etaTime: eta.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
            isNext: (i === startIndex + 1)
        });
    }
    return allETAs;
}
// =======================================================

// =======================================================
// AUTO REFRESH LOGIC (AJAX/FETCH API)
// =======================================================
async function refreshTable(){
    const tbody=document.getElementById('busTableBody'); 
    
    try {
        // 1. Fetch latest data from the server
        const response = await fetch('fetch_bus_data.php');
        if (!response.ok) throw new Error('Network response was not ok');
        const data = await response.json();
        
        // 2. Update global data variables
        BUS_LIST = data.buses;
        TRAVEL_TIMES = data.travel_times;
        // TERMINALS = data.terminals; // Assuming TERMINALS list is static and already loaded

    } catch (error) {
        console.error('Error fetching bus data:', error);
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color: red;">Failed to load data. Trying again soon.</td></tr>';
        // Stop execution if data fetch fails
        return; 
    }
    
    // 3. Filtering logic (remains the same)
    const selectedCompany = document.getElementById('companyFilter').value;
    const selectedTerminal = document.getElementById('terminalFilter').value;
    
    const filteredBuses = BUS_LIST.filter(b=>{
        const companyMatch = !selectedCompany || b.company.toLowerCase().includes(selectedCompany.toLowerCase());
        
        let latestTerminal = TERMINALS[0].name;
        for(let i=TERMINALS.length-1;i>=0;i--){
            if(b[`arrival_${i+1}`] && b[`arrival_${i+1}`]!=="0000-00-00 00:00:00"){ latestTerminal=TERMINALS[i].name; break; }
        }
        
        const terminalIndex = TERMINALS.map(t=>t.name).indexOf(selectedTerminal);
        const latestTerminalIndex = TERMINALS.map(t=>t.name).indexOf(latestTerminal);
        const terminalMatch = !selectedTerminal || (latestTerminalIndex <= terminalIndex);
        
        return companyMatch && terminalMatch;
    });

    // 4. Update table content
    tbody.innerHTML = "";
    const tableHeaders = ['Company', 'Plate', 'Last Stop / Status', 'All ETA', 'Track'];

    if (filteredBuses.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No buses found matching the current filters.</td></tr>';
    } else {
        filteredBuses.forEach(bus=>{
            
            let latestTerminal = TERMINALS[0].name;
            let latestTerminalIndex = 0;
            for(let i=TERMINALS.length-1;i>=0;i--){
                if(bus[`arrival_${i+1}`] && bus[`arrival_${i+1}`]!=="0000-00-00 00:00:00"){ latestTerminal=TERMINALS[i].name; latestTerminalIndex=i; break; }
            }
            
            const isFinalStop = (latestTerminalIndex === TERMINALS.length - 1);
            
            const allETAs = calculateAllETAs(bus, latestTerminal, isFinalStop);

            let statusText = `Last Stop: ${latestTerminal}`;
            let etaDisplay = '';

            if (isFinalStop) {
                statusText = `<span class="arrived-badge">ARRIVED at ${latestTerminal}</span>`;
                etaDisplay = `<span class="arrived-badge">Trip Ended</span>`;
            } else if (allETAs.length === 0 && latestTerminalIndex === 0) {
                etaDisplay = 'Route Not Started'; 
            } else {
                etaDisplay = allETAs.map(eta => {
                    const badgeClass = eta.isNext ? 'eta-badge' : 'eta-badge'; 
                    const badgeStyle = eta.isNext ? 'font-weight: bold; background:#0ea5e9; color:white;' : 'font-weight: normal; background:#dbeafe; color:#1e40af;';

                    return `<div style="display:flex; justify-content: space-between; align-items: center; margin: 2px 0; font-size:14px;">
                                <span style="font-weight: normal; color: #555;">${eta.terminal}:</span>
                                <span class="${badgeClass}" style="${badgeStyle}">${eta.etaTime}</span>
                            </div>`;
                }).join('');
            }

            let rowHtml=`<tr>
                <td data-label="${tableHeaders[0]}">${bus.company}</td>
                <td data-label="${tableHeaders[1]}">${bus.plate}</td>
                <td data-label="${tableHeaders[2]}">${statusText}</td>
                <td data-label="${tableHeaders[3]}" style="text-align: right;">${etaDisplay}</td>
                <td data-label="${tableHeaders[4]}"><button class="track-btn" onclick="trackBus('${bus.plate}', '${latestTerminal}')"><i class="fas fa-search-location"></i> Track</button></td>
            </tr>`;

            tbody.innerHTML+=rowHtml;
        });
    }

    // 5. Update map markers
    updateBusMarkers(filteredBuses);
}

function trackBus(plate, latestTerminal){
    const basePos = TERMINALS.find(t=>t.name===latestTerminal);
    if(basePos){
        toggleMapExpansion();
        map.setView([parseFloat(basePos.lat), parseFloat(basePos.lng)], 14, {animate:true});
        const marker = busMarkers[plate];
        if(marker) marker.openPopup();
    } else {
        alert('Bus location not yet available.');
    }
}


// Initial load and auto refresh (Uses AJAX)
refreshTable();
setInterval(refreshTable, 5000); // Calls refreshTable() every 5 seconds

</script>
</body>
</html>