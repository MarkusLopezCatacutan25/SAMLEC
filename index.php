<?php  
include("connections.php");  

$email = $password = "";  
$emailErr = $passwordErr = "";  

if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    if (!empty($_POST["email"]) && !empty($_POST["password"])) {  
        $email = $_POST["email"];  
        $password = $_POST["password"];  

        // Check admin credentials first  
        if ($email === 'markus@admin.com' && $password === 'admin') {  
            header("Location: admin.php");  
            exit;  
        }  
        
        // Using prepared statements to prevent SQL injection  
        $stmt = $connections->prepare("SELECT * FROM mytbl WHERE email=? AND password=?");  
        $stmt->bind_param("ss", $email, $password);  
        $stmt->execute();  
        $result = $stmt->get_result();  

        if ($result->num_rows > 0) {  
            session_start();  
            $_SESSION['email'] = $email;  
            header("Location: user.php");  
            exit;  
        } else {  
            echo "<script>alert('Invalid email or password.');</script>";  
        }  
    } else {  
        echo "<script>alert('Please fill in all fields.');</script>";  
    }  
}  
?>  

<!DOCTYPE html>  
<html lang="en">  
<head>  
    <meta charset="UTF-8">  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>Login</title>  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">  
    <link rel="stylesheet" href="indexstyle.css">  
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

        <div class="form-container">  
            <form class="form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">  
                <p class="form-title">Welcome Back!</p>  
                <p>Don't have an account? <a class="signup-link" href="signup.php">Create a new account now,</a> it's FREE! Takes less than a minute.</p>  
                <div class="input-container">  
                    <input placeholder="Email" type="email" name="email" required>  
                </div>  
                <div class="input-container">  
                    <input placeholder="Password" type="password" name="password" required>  
                </div>  
                <button class="submit" type="submit">Login Now</button>  
                <p class="signup-link">  
                    <a href="forgot-pass.php">Forgot password? Click here</a>  
                </p>  
            </form>  
        </div>  
    </div>  

    <div class="footer">  
        <p>&copy; 2025 Your E-commerce Site. All rights reserved.</p>  
    </div>  
</body>  
</html>