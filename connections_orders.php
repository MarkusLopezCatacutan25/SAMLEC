<?php  
// Default credentials (XAMPP default). Override via db.local.php if present.
$host = '127.0.0.1'; // Use IP to avoid socket/auth quirks
$username = 'root';
$password = '';
$dbname = 'admin_db';

// Allow local override without committing secrets
$localCfgPath = __DIR__ . DIRECTORY_SEPARATOR . 'db.local.php';
if (file_exists($localCfgPath)) {
    $cfg = require $localCfgPath;
    if (is_array($cfg)) {
        $host = $cfg['host'] ?? $host;
        $username = $cfg['username'] ?? $username;
        $password = $cfg['password'] ?? $password;
        $dbname = $cfg['database'] ?? $dbname;
    }
}

// Create connection
$connections = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($connections->connect_error) {
    die('Connection failed: ' . $connections->connect_error);
}
?>