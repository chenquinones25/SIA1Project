<?php
// menu.php
?>
<style>
/* Sidebar container */
.sidebar {
  height: 100vh; /* full height */
  width: 220px;
  position: fixed;
  top: 0;
  left: 0;
  background-color: #1e1e2f;
  padding-top: 20px;
  display: flex;
  flex-direction: column;
  box-shadow: 2px 0 5px rgba(0,0,0,0.1);
  z-index: 1000;
}

/* Sidebar links */
.sidebar a {
  padding: 12px 20px;
  text-decoration: none;
  font-size: 16px;
  color: #fff;
  display: flex;
  align-items: center;
  gap: 10px;
  transition: background 0.3s;
  border-radius: 6px;
  margin: 5px 10px;
}

/* Hover effect */
.sidebar a:hover {
  background-color: #007BFF;
}

/* Active link highlight */
.sidebar a.active {
  background-color: #0056b3;
}

/* Push main content to the right */
.main-content {
  margin-left: 240px;
  padding: 20px;
}

/* Optional: Scrollable sidebar */
.sidebar::-webkit-scrollbar {
  width: 6px;
}
.sidebar::-webkit-scrollbar-thumb {
  background-color: rgba(255,255,255,0.2);
  border-radius: 3px;
}
</style>

<div class="sidebar" id="sidebar">
  <a href="dashboard.php">🏠 Home</a>
  <a href="bus_management.php">🚌 Bus Management</a>
  <a href="announcements.php">📢 Announcements</a>
  <a href="feedback.php">⭐ Feedback</a>
</div>
