<?php
// filepath: c:\xampp1\htdocs\SIA1Project\User\bus_updates_sse.php

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

require 'db.php'; // Include database connection

while (true) {
    // Fetch the latest bus data
    $result = $conn->query("SELECT * FROM buses ORDER BY updated_at DESC");
    $buses = [];
    while ($row = $result->fetch_assoc()) {
        $buses[] = $row;
    }

    // Send the data as a JSON string
    echo "data: " . json_encode($buses) . "\n\n";
    ob_flush();
    flush();

    // Wait for 3 seconds before checking for updates again
    sleep(3);
}
?>