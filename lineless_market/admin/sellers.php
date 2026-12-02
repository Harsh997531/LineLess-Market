
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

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
            $message = "This email already exists.";
        } else {

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $role = "seller";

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
                $message = "Seller account created successfully!";
            } else {
                $message = "Seller account creation failed.";
            }
        }
    }
}

$sellers = $conn->query(
    "SELECT id, name, email, phone, created_at
     FROM users WHERE role = 'seller'
     ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seller Management</title>

<style>
*{
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    background:#f1f5f9;
    margin:0;
    padding:20px;
}

.container{
    max-width:900px;
    margin:20px auto;
}

.box{
    background:white;
    padding:25px;
    margin-bottom:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
}

h2,h3{
    color:#166534;
    margin-bottom:15px;
}

input,button{
    width:100%;
    padding:12px;
    margin:10px 0;
    border:1px solid #ccc;
    border-radius:7px;
}

button{
    background:#16a34a;
    color:white;
    border:none;
    cursor:pointer;
    font-weight:bold;
}

button:hover{
    background:#14532d;
}

.message{
    margin:10px 0;
    color:#166534;
    font-weight:bold;
}

table{
    width:100%;
    border-collapse:collapse;
}

th,td{
    padding:12px;
    border:1px solid #ddd;
    text-align:left;
}

th{
    background:#166534;
    color:white;
}

.back{
    display:inline-block;
    background:#166534;
    color:white;
    padding:10px 15px;
    text-decoration:none;
    border-radius:7px;
    margin-bottom:20px;
}

.tablebox{
    overflow-x:auto;
}
</style>
</head>

<body>

<div class="container">

<a class="back" href="dashboard.php">← Admin Dashboard</a>

<div class="box">

<h2>➕ Add New Seller</h2>

<p class="message">
<?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

<input type="text" name="name" placeholder="Seller Full Name" required>

<input type="email" name="email" placeholder="Seller Email" required>

<input type="text" name="phone" placeholder="Seller Phone Number">

<input type="password" name="password" placeholder="Seller Password" required>

<button type="submit">Create Seller Account</button>

</form>

</div>

<div class="box">

<h3>👨‍💼 Registered Sellers</h3>

<div class="tablebox">

<table>

<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>Created</th>
</tr>
</thead>

<tbody>

<?php while($seller = $sellers->fetch_assoc()) { ?>

<tr>
<td><?php echo $seller["id"]; ?></td>

<td><?php echo htmlspecialchars($seller["name"]); ?></td>

<td><?php echo htmlspecialchars($seller["email"]); ?></td>

<td><?php echo htmlspecialchars($seller["phone"] ?? ""); ?></td>

<td><?php echo htmlspecialchars($seller["created_at"]); ?></td>
</tr>

<?php } ?>

</tbody>

</table>

</div>
</div>

</div>

</body>
</html>
