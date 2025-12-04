<?php  
$connections = mysqli_connect("localhost", "root", "", "mydb(1)");  
if (mysqli_connect_errno()){  
    echo "Failed to connect to MySQL: " . mysqli_connect_error();  
}  
?>  