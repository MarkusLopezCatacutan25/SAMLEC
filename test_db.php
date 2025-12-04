<?php
include 'connections.php';
if (!isset($connections) || !($connections instanceof mysqli)) { echo 'No $connections'; exit; }
$r = mysqli_query($connections, "SELECT DATABASE() AS dbname");
$row = mysqli_fetch_assoc($r);
echo "Connected to DB: " . htmlspecialchars($row['dbname']) . "<br><br>";
$q = mysqli_query($connections, "SHOW TABLES");
echo "Tables:<br>";
while ($r = mysqli_fetch_row($q)) echo htmlspecialchars($r[0]) . "<br>";