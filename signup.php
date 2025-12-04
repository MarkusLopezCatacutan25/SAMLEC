<?php  
include("connections.php");  

$name = $address = $email = $password = $cpassword = "";  
$nameErr = $addressErr = $emailErr = $passwordErr = $cpasswordErr = "";  

if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    // Log POST data for debugging  
    error_log(print_r($_POST, true));  

    // Validate inputs  
    if (empty(trim($_POST["name"]))) {  
        $nameErr = "Name is required!";  
    } else {  
        $name = trim($_POST["name"]);  
    }  

    if (empty(trim($_POST["address"]))) {  
        $addressErr = "Address is required!";  
    } else {  
        $address = trim($_POST["address"]);  
    }  

    if (empty(trim($_POST["email"]))) {  
        $emailErr = "Email is required!";  
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {  
        $emailErr = "Invalid email format!";  
    } else {  
        $email = trim($_POST["email"]);  
    }  

    if (empty(trim($_POST["password"]))) {  
        $passwordErr = "Password is required!";  
    } elseif (strlen(trim($_POST["password"])) < 6) {  
        $passwordErr = "Password should be at least 6 characters!";  
    } else {  
        $password = trim($_POST["password"]);  
    }  

    if (empty(trim($_POST["cpassword"]))) {  
        $cpasswordErr = "Confirm Password is required!";  
    } elseif ($_POST["cpassword"] !== $password) {  
        $cpasswordErr = "Confirm Password must match Password!";  
    } else {  
        $cpassword = $_POST["cpassword"];  
    }  

    // If no errors, proceed with the database query  
    if (empty($nameErr) && empty($addressErr) && empty($emailErr) && empty($passwordErr) && empty($cpasswordErr)) {  
        $stmt = $connections->prepare("SELECT * FROM mytbl WHERE email=?");  

        if ($stmt === false) {  
            error_log("Prepare failed: (" . $connections->errno . ") " . $connections->error);  
        } else {  
            $stmt->bind_param("s", $email);  
            $stmt->execute();  
            $result = $stmt->get_result();  

            if ($result->num_rows > 0) {  
                $emailErr = "Email is already registered!";  
            } else {  
                // Hash the password before storing  
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);  
                $insert_stmt = $connections->prepare("INSERT INTO mytbl (name, address, email, password, account_type) VALUES (?, ?, ?, ?, '2')");  
                
                if (!$insert_stmt) {  
                    error_log("Insert statement failed: (" . $connections->errno . ") " . $connections->error);  
                } else {  
                    $insert_stmt->bind_param("ssss", $name, $address, $email, $hashedPassword);  

                    if ($insert_stmt->execute()) {  
                        header("Location: user.php");  
                        exit();  
                    } else {  
                        error_log("SQL Error: " . $insert_stmt->error);  
                        echo "<div class='error-message'>Error inserting record: " . $insert_stmt->error . "</div>";  
                    }  
                }  
                
                $insert_stmt->close();  
            }  
        }  
        
        $stmt->close();  
    }  
}  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Sign Up</title>  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="signup1.css">  
</head>  
<body>  
<div class="header">  
    <?php include("nav.php"); ?>  
    <h1>RADIANT FITNESS</h1>  
</div>  

<div class="main-container">  
    <div class="welcome-message">  
        <h2>WELCOME TO RADIANT FITNESS</h2>  
        <p style="font-size: 1.2rem;">Where your journey to a healthier you begins! Explore our premium fitness products and unlock your full potential today!</p>  
    </div>  

    <!-- Sign Up Form -->  
    <div class="form-container">  
        <form class="form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">  
            <p class="form-title">Create Your Account</p>  

            <div class="input-container">  
                <input placeholder="Enter name" type="text" name="name" required>  
                <div class="error-message"><?php echo $nameErr; ?></div>  
            </div>  

            <div class="input-container">  
                <input placeholder="Enter address" type="text" name="address" required>  
                <div class="error-message"><?php echo $addressErr; ?></div>  
            </div>  

            <div class="input-container">  
                <input placeholder="Enter email" type="email" name="email" required>  
                <div class="error-message"><?php echo $emailErr; ?></div>  
            </div>  

            <div class="input-container">  
                <input placeholder="Enter password" type="password" name="password" required>  
                <div class="error-message"><?php echo $passwordErr; ?></div>  
            </div>  

            <div class="input-container">  
                <input placeholder="Confirm password" type="password" name="cpassword" required>  
                <div class="error-message"><?php echo $cpasswordErr; ?></div>  
            </div>  

            <button class="submit" type="submit">Sign Up</button>  

            <p class="signup-link">  
                Already have an account?  
                <a href="index.php">Sign in</a>  
            </p>  
        </form>  
    </div>  
</div>

<div class="footer">  
    <p>&copy; 2025 Your E-commerce Site. All rights reserved.</p>  
</div>  
</body>  
</html>