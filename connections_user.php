<?php
$host = 'localhost';
$username = 'root';
$password = '';
$db_name = 'admin_db';

$connections_user = mysqli_connect($host, $username, $password, $db_name);
if (!$connections_user) {
    error_log('connections_user.php connect error: ' . mysqli_connect_error());
    die('Database connection error (user DB).');
}
mysqli_set_charset($connections_user, 'utf8mb4');
?>