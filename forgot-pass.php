<?php
include("connections.php");

$email = $new_password = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST["email"]) && !empty($_POST["new_password"])) {
        $email = $_POST["email"];
        $new_password = $_POST["new_password"];

        // Check if the email exists
        $stmt = $connections->prepare("SELECT * FROM mytbl WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update the password
            $stmt_update = $connections->prepare("UPDATE mytbl SET password=? WHERE email=?");
            $stmt_update->bind_param("ss", $new_password, $email);
            if ($stmt_update->execute()) {
                $message = "Password updated successfully! You can now <a href='index.php'>login</a>.";
            } else {
                $message = "Error updating password. Please try again.";
            }
            $stmt_update->close();
        } else {
            $message = "Email not found.";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;600&display=swap" rel="stylesheet">
    <style>
    body {
    background: #f9f9f9;
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    margin: 0;
    display: flex;
    flex-direction: column;
}
.header {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 80px;
    background: transparent;
    margin-bottom: 20px; /* Reduced from 40px */
}

    .header h1 {
        color: #222;
        font-size: 2.2rem;
        font-weight: 700;
        letter-spacing: 2px;
        margin: 0;
    }
.center-wrapper {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 60vh; /* Reduced from 80vh */
    margin-top: -50px; /* Added negative margin to pull content up */
}

.forgot-container {
    background: #fff;
    padding: 32px 28px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    max-width: 350px;
    width: 100%;
    margin: 0 auto;
}
    h2 {
        text-align: center;
        margin-bottom: 24px;
        color: #222;
        font-weight: 700;
    }
.nav-container {  
margin-right: auto;  
}  

.nav-container a {  
    color: black;  
    text-decoration: none;  
    padding: 10px;  
    display: block;  
    transition: box-shadow 0.3s ease; /* Smooth transition for shadow */  
}  

.nav-container a:hover {  
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); /* Blurred shadow effect */  
}  


.navbar {
    position: absolute;
    top: 10px;
    left: 10px;
    padding: 10px;
    border-radius: 5px;
}

.navbar ul {
    list-style-type: none;
    margin: 0;
    padding: 0;
    display: flex;
    gap: 10px;
}

.navbar ul li {
    display: inline;
}

.navbar ul li a {
    color: black;
    text-decoration: none;
    padding: 10px;
}

.navbar ul li a:hover {
    font-weight: Bolder;
}

    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #222;
    }
    input[type="email"], input[type="password"] {
        width: 100%;
        padding: 12px;
        margin-bottom: 18px;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        background: #f7f7f7;
        font-size: 16px;
        box-sizing: border-box;
    }
    button {
        width: 100%;
        padding: 12px;
        background: #007bff;
        color: #fff;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 8px;
    }
    button:hover {
        background: #0056b3;
    }
    .message {
        text-align: center;
        margin-top: 16px;
        color: #d32f2f;
    }
    .message a {
        color: #007bff;
        text-decoration: underline;
    }
    @media (max-width: 500px) {
        .forgot-container {
            padding: 18px 6vw;
        }
        .header h1 {
            font-size: 1.3rem;
        }
    }
    </style>
</head>
<body>
<div class="header">  
        <?php include("nav.php"); ?>  
        <h1>RADIANT FITNESS</h1>  
    </div>  

<div class="center-wrapper">
    <div class="forgot-container">
        <h2>Forgot Password</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email" required>

            <label for="new_password">New Password</label>
            <input type="password" name="new_password" id="new_password" required>

            <button type="submit">Reset Password</button>
        </form>
        <div style="text-align:center; margin-top:12px;">
            <a href="index.php">Back to Login</a>
        </div>
    </div>
</div>
</body>
</html>