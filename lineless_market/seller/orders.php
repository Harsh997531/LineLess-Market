
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "seller") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$sql = "SELECT orders.*, users.name AS customer_name
        FROM orders
        JOIN users ON orders.user_id = users.id
        ORDER BY orders.id DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Seller Orders - LineLess Market</title>

<style>

*{
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    margin:0;
    background:#f1f5f9;
}

header{
    background:#1e40af;
    color:white;
    padding:20px;
}

.container{
    max-width:1100px;
    margin:30px auto;
    padding:20px;
}

.box{
    background:white;
    padding:20px;
    border-radius:10px;
    overflow-x:auto;
    box-shadow:0 3px 10px #ddd;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
    min-width:850px;
}

th,td{
    padding:12px;
    border:1px solid #ddd;
    text-align:left;
}

th{
    background:#1e40af;
    color:white;
}

.payment{
    font-weight:bold;
}

.real-upi{
    color:#166534;
}

.real-cash{
    color:#1e40af;
}

.demo-payment{
    color:#b8860b;
    font-weight:bold;
    background:#fff8db;
}

.status{
    font-weight:bold;
}

a{
    display:inline-block;
    margin-top:15px;
    background:#1e40af;
    color:white;
    padding:10px 15px;
    text-decoration:none;
    border-radius:6px;
}

a:hover{
    background:#1d4ed8;
}

</style>
</head>

<body>

<header>
<h2>🛒 LineLess Market - Seller Orders</h2>
</header>

<div class="container">

<div class="box">

<h2>📦 All Customer Orders</h2>

<table>

<tr>
<th>Order ID</th>
<th>Customer</th>
<th>Amount</th>
<th>Payment</th>
<th>Payment Status</th>
<th>Order Status</th>
<th>Date</th>
</tr>

<?php if($result && $result->num_rows > 0): ?>

<?php while($row = $result->fetch_assoc()): ?>

<tr>

<td>
#<?php echo (int)$row["id"]; ?>
</td>

<td>
<?php echo htmlspecialchars($row["customer_name"]); ?>
</td>

<td>
₹<?php echo number_format((float)$row["total_amount"],2); ?>
</td>

<td class="payment">

<?php

$method = $row["payment_method"] ?? "Not Selected";
$payment_class = "payment";

if ($method == "UPI") {

    $display_method = "📲 Real UPI";

    $payment_class = "real-upi";

} elseif ($method == "Cash") {

    $display_method = "💵 Cash";

    $payment_class = "real-cash";

} elseif ($method == "Demo Online") {

    $display_method = "🧪 Demo Online";

    $payment_class = "demo-payment";

} elseif ($method == "Demo Cash") {

    $display_method = "🧪 Demo Cash";

    $payment_class = "demo-payment";

} elseif ($method == "Demo") {

    $display_method = "🧪 Demo Payment";

    $payment_class = "demo-payment";

} else {

    $display_method = $method;
}

?>

<span class="<?php echo $payment_class; ?>">
<?php echo htmlspecialchars($display_method); ?>
</span>

</td>

<td class="status">
<?php echo htmlspecialchars($row["payment_status"]); ?>
</td>

<td class="status">
<?php echo htmlspecialchars($row["order_status"]); ?>
</td>

<td>
<?php echo htmlspecialchars($row["created_at"]); ?>
</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="7">No orders found.</td>
</tr>

<?php endif; ?>

</table>

<a href="dashboard.php">← Seller Dashboard</a>

</div>

</div>

</body>
</html>
