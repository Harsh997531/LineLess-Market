<?php
session_start();
require_once "config/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_role"] = $user["role"];

            if ($user["role"] == "admin") {
                header("Location: admin/dashboard.php");
            } elseif ($user["role"] == "seller") {
                header("Location: seller/dashboard.php");
            } else {
                header("Location: customer/dashboard.php");
            }
            exit();
        }
    }

    $message = "Invalid email or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - LineLess Market</title>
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
<h2>LineLess Market Login</h2>

<p class="message"><?php echo htmlspecialchars($message); ?></p>

<form method="POST">
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
</form>

<p style="text-align:center">
New Customer? <a href="register.php">Register</a>
</p>

<p style="text-align:center">
<a href="index.php">Home</a>
</p>
</div>
</body>
</html>