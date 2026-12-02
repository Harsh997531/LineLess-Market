
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "seller") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$message = "";

// Confirm cash payment
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $order_id = (int)$_POST["order_id"];

    $stmt = $conn->prepare(
        "UPDATE orders
         SET payment_status = 'Paid'
         WHERE id = ?
         AND payment_method = 'Cash'
         AND payment_status = 'Pending'
         AND order_status = 'Completed'"
    );

    $stmt->bind_param("i", $order_id);
    $stmt->execute();

    if ($stmt->affected_rows == 1) {
        $message = "Cash payment confirmed successfully!";
    } else {
        $message = "Payment could not be updated.";
    }
}

// Fetch pending cash payments
$result = $conn->query(
    "SELECT o.id, o.total_amount, o.created_at,
            u.name, u.email
     FROM orders o
     INNER JOIN users u ON o.user_id = u.id
     WHERE o.payment_method = 'Cash'
     AND o.payment_status = 'Pending'
     AND o.order_status = 'Completed'
     ORDER BY o.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Cash Payments - LineLess Market</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f1f5f9;
}

header {
    background: #1d4ed8;
    color: white;
    padding: 20px;
}

.container {
    max-width: 850px;
    margin: 30px auto;
    padding: 20px;
}

.box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #ddd;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

button {
    background: #16a34a;
    color: white;
    border: none;
    padding: 10px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 7px;
}

.back {
    display: inline-block;
    background: #334155;
    color: white;
    padding: 12px;
    border-radius: 7px;
    text-decoration: none;
    margin-top: 15px;
}

</style>

</head>

<body>

<header>
<h2>🛒 LineLess Market - Cash Payments</h2>
</header>

<div class="container">
<div class="box">

<h2>💵 Pending Cash Payments</h2>

<?php if($message != ""): ?>
<div class="message">
<?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<?php if($result->num_rows > 0): ?>

<table>

<thead>
<tr>
<th>Order</th>
<th>Customer</th>
<th>Amount</th>
<th>Date</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()): ?>

<tr>

<td>#<?php echo (int)$row["id"]; ?></td>

<td>
<?php echo htmlspecialchars($row["name"]); ?>
<br>
<small><?php echo htmlspecialchars($row["email"]); ?></small>
</td>

<td>
₹<?php echo number_format((float)$row["total_amount"], 2); ?>
</td>

<td>
<?php echo htmlspecialchars($row["created_at"]); ?>
</td>

<td>

<form method="POST"
onsubmit="return confirm('Confirm cash received from customer?');">

<input type="hidden"
name="order_id"
value="<?php echo (int)$row["id"]; ?>">

<button type="submit">
Confirm Cash Received
</button>

</form>

</td>

</tr>

<?php endwhile; ?>

</tbody>
</table>

<?php else: ?>

<p>No pending cash payments.</p>

<?php endif; ?>

<a href="dashboard.php" class="back">
← Seller Dashboard
</a>

<a href="orders.php" class="back">
View Orders
</a>

</div>
</div>

</body>
</html>
