<?php
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];

    if ($name == "" || $email == "" || $password == "") {
        $message = "Please fill all required fields.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "Email already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role = "customer";

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, phone, password, role)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssss",
                $name,
                $email,
                $phone,
                $hashed,
                $role
            );

            if ($stmt->execute()) {
                header("Location: login.php");
                exit();
            } else {
                $message = "Registration failed.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Registration</title>
<style>
*{box-sizing:border-box;font-family:Arial}
body{background:#eef2f7;margin:0;padding:20px}
.box{max-width:420px;margin:40px auto;background:white;padding:25px;
border-radius:12px;box-shadow:0 4px 15px #ddd}
h2{text-align:center;color:#166534}
input,button{width:100%;padding:12px;margin:10px 0;
border:1px solid #ccc;border-radius:7px}
button{background:#16a34a;color:white;border:0;cursor:pointer}
.message{color:red;text-align:center}
a{color:#166534}
</style>
</head>
<body>
<div class="box">
<h2>Customer Registration</h2>

<p class="message"><?php echo htmlspecialchars($message); ?></p>

<form method="POST">
<input type="text" name="name" placeholder="Full Name" required>
<input type="email" name="email" placeholder="Email" required>
<input type="text" name="phone" placeholder="Phone Number">
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Register</button>
</form>

<p style="text-align:center">
Already registered? <a href="login.php">Login</a>
</p>
</div>
</body>
</html>