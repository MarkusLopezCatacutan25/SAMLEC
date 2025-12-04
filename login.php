<?php  

include("connections.php");  

$name = $address = $email = $password = $cpassword = "";  
$nameErr = $addressErr = $emailErr = $passwordErr = $cpasswordErr = "";  

if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    if (!empty($_POST["email"]) && !empty($_POST["password"])) {  
        $email = $_POST["email"];  
        $password = $_POST["password"];  
        
        // Validate user against the database  
        $query = mysqli_query($connections, "SELECT * FROM mytbl WHERE email='$email' AND password='$password'");  
        
        if (mysqli_num_rows($query) > 0) {  
            // User exists, log them in  
            echo "<script>alert('Login successful!'); window.location.href='dashboard.php';</script>";  
        } else {  
            echo "<script>alert('Invalid email or password.');</script>";  
        }  
    } else {  
        echo "<script>alert('Please fill in all fields.');</script>";  
    }  
}  
?>  

<style>  
.form-container {  
    display: flex;  
    justify-content: center;  
    align-items: center;  
    height: 100vh;   
}  

body {  
    background-image: url('bg1.png');   
    background-size: contain;   
    background-position: center;  
    background-repeat: no-repeat;  
    height: 100vh;  
    margin: 0; 
}  

.header {  
    background-color:  #3d3b3b; /* Gradient background */  
    color: #fff;  
    padding: 1.5rem 2rem; /* Adjust padding for height */  
    display: flex; /* Use flexbox */  
    justify-content: center; /* Center horizontally */  
    align-items: center; /* Center vertically */  
    height: 80px; /* Increase height */  
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Subtle shadow */  
    position: relative; /* Enables positioning of the icon */  
}  

.site-title {  
    font-family: 'Poppins', sans-serif; /* Ensure this also uses the new font */  
    font-size: 2rem;  
    font-weight: 600; /* Use a weight that suits your design */  
    margin: 0;  
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);   
}  

.nav-container {  
    margin-right: auto; /* Push nav items to the left */  
}  

.nav-container a {  
    padding: 0.5rem 1rem; /* Add padding for clickable area */  
    margin: 0 10px; /* Space between nav links */  
}  

.nav-container a {
    color: white;
    text-decoration: none;
    padding: 10px;
    display: block;
}

.nav-container a:hover {
    background-color: #555;
}

.navbar {
    position: absolute;
    top: 10px;
    left: 10px;
    background-color: #3d3b3b;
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
    color: white;
    text-decoration: none;
    padding: 10px;
}

.navbar ul li a:hover {
    background-color: #555;
    border-radius: 5px;
}


/* Ensure body content shifts right */
.main-content {
    margin-left: 220px; /* Adjust based on nav width */
}


.footer {  
    background-color: #fff;  
    color: #333; /* Assuming a darker color for text */  
    text-align: center;  
    padding: 1rem;  
    position: relative;  
    bottom: 0;  
    width: 100%;  
}  

.form {  
  background-color: #ff2626;  
  display: block;  
  padding: 1rem;  
  max-width: 350px;  
  border-radius: 0.5rem;  
  box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.2), 0 6px 12px -4px rgba(0, 0, 0, 0.15);  
}  

.form-title {  
  font-size: 1.25rem;  
  line-height: 1.75rem;  
  font-weight: 600;  
  text-align: center;  
  color: #fff;  
}  

.input-container {  
  position: relative;  
}  

.input-container input, .form button {  
  outline: none;  
  border: 1px solid #e5e7eb;  
  margin: 8px 0;  
}  

.input-container input {  
  background-color: #fff;  
  padding: 1rem;  
  padding-right: 3rem;  
  font-size: 0.875rem;  
  line-height: 1.25rem;  
  width: 300px;  
  border-radius: 0.5rem;  
  box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);  
}  

.input-container span {  
  display: grid;  
  position: absolute;  
  top: 0;  
  bottom: 0;  
  right: 0;  
  padding-left: 1rem;  
  padding-right: 1rem;  
  place-content: center;  
}  

.input-container span svg {  
  color: #9CA3AF;  
  width: 1rem;  
  height: 1rem;  
}  

.submit {  
  display: block;  
  padding-top: 0.75rem;  
  padding-bottom: 0.75rem;  
  padding-left: 1.25rem;  
  padding-right: 1.25rem;  
  background-color: #4F46E5;  
  color: #ffffff;  
  font-size: 0.875rem;  
  line-height: 1.25rem;  
  font-weight: 500;  
  width: 100%;  
  border-radius: 0.5rem;  
  text-transform: uppercase;  
}  

.signup-link {  
  color: #6B7280;  
  font-size: 0.875rem;  
  line-height: 1.25rem;  
  text-align: center;  
}  

.signup-link a {  
  text-decoration: underline;  
}  
</style>  

<br>  


<div class="header">  
<?php include("nav.php"); ?>  
    <h1>E-Fitness</h1>  
</div>  



<br>  
<br>  

<!-- New Sign-in Form -->  
<div class="form-container">  
    <form class="form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">  
        <p class="form-title">Sign in to your account</p>  
        <div class="input-container">  
            <input placeholder="Enter email" type="email" name="email" required>  
            <span>  
                <svg stroke="currentColor" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">  
                    <path d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"></path>  
                </svg>  
            </span>  
        </div>  
        <div class="input-container">  
            <input placeholder="Enter password" type="password" name="password" required>  
            <span>  
                <svg stroke="currentColor" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">  
                    <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"></path>  
                    <path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"></path>  
                </svg>  
            </span>  
        </div>  
        <button class="submit" type="submit">Sign in</button>  

        <p class="signup-link">  
            No account?  
            <a href="signup.php">Sign up</a>  
        </p>  
    </form>  
</div>  

<div class="footer">  
    <p>&copy; 2025 Your E-commerce Site. All rights reserved.</p>  
</div>  

<?php  

include("connections.php");  

$name = $address = $email = $password = $cpassword = "";  
$nameErr = $addressErr = $emailErr = $passwordErr = $cpasswordErr = "";  

if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    if(empty($_POST["name"])){  
        $nameErr = "Name is required!";  
    } else {  
        $name = $_POST["name"];  
    }  

    if(empty($_POST["address"])){  
        $addressErr = "Address is required!";  
    } else {  
        $address = $_POST["address"];  
    }  

    if(empty($_POST["email"])){  
        $emailErr = "Email is required!";  
    } else {  
        $email = $_POST["email"];   
    }  

    if(empty($_POST["password"])){  
        $passwordErr = "Password is required!";  
    }else{  
        $password = $_POST["password"];  
    }  

    if($_POST["cpassword"] !== $password){  
        $cpasswordErr = "Confirm Password must match Password!";  
    } else {  
        $cpassword = $_POST["cpassword"];  
    }  

    if($name && $address && $email && $password && $cpassword){  
        $check_email = mysqli_query($connections, "SELECT * FROM mytbl WHERE email='$email' ");  
        $check_email_row = mysqli_num_rows($check_email);  

        if($check_email_row > 0){  
            $emailErr = "Email is already registered!";  
        } else {  
            $query = mysqli_query($connections, "INSERT INTO mytbl(name, address, email, password, account_type) VALUES('$name', '$address', '$email', '$password','2')");  
            echo "<script language='javascript'>alert('New Record has been inserted!')</script>";  
            echo "<script>window.location.href='index.php';</script>";  
        }  
    }  
}  
?>  