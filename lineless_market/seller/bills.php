
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "seller") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$orders = $conn->query("
    SELECT orders.*, users.name AS customer_name
    FROM orders
    JOIN users ON orders.user_id = users.id
    WHERE orders.order_status = 'Completed'
    ORDER BY orders.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seller Bills - LineLess Market</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding: 20px;
    margin: 0;
}

.container {
    max-width: 1000px;
    margin: auto;
}

h2 {
    text-align: center;
    color: #1e40af;
}

.bill {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}

th {
    background: #eee;
}

.total {
    font-size: 18px;
    font-weight: bold;
    color: #198754;
}

button, a {
    display: inline-block;
    padding: 10px 15px;
    margin-top: 10px;
    border: none;
    border-radius: 5px;
    background: #198754;
    color: white;
    text-decoration: none;
    cursor: pointer;
}

button:hover, a:hover {
    background: #146c43;
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .no-print {
        display: none !important;
    }

    .bill {
        box-shadow: none;
        border: 1px solid #ccc;
    }
}
</style>
</head>

<body>

<div class="container">

<h2>🧾 Seller Bills</h2>

<?php if ($orders && $orders->num_rows > 0): ?>

<?php while ($order = $orders->fetch_assoc()): ?>

<div class="bill" id="bill-<?php echo (int)$order['id']; ?>">

<h2>🛒 LineLess Market</h2>

<h3>Bill #<?php echo (int)$order['id']; ?></h3>

<p>
<strong>Customer:</strong>
<?php echo htmlspecialchars($order['customer_name']); ?>
</p>

<p>
<strong>Date:</strong>
<?php echo htmlspecialchars($order['created_at']); ?>
</p>

<p>
<strong>Payment:</strong>
<?php
$payment_method = $order['payment_method'] ?? "Not Selected";

if ($payment_method == "UPI") {
    $payment_method = "PhonePe";
}

echo htmlspecialchars($payment_method);
?>
</p>

<p>
<strong>Payment Status:</strong>
<?php echo htmlspecialchars($order['payment_status']); ?>
</p>

<p>
<strong>Order Status:</strong>
<?php echo htmlspecialchars($order['order_status']); ?>
</p>

<table>
<thead>
<tr>
<th>Product</th>
<th>Code</th>
<th>Qty</th>
<th>Price</th>
<th>Subtotal</th>
</tr>
</thead>

<tbody>

<?php
$item_stmt = $conn->prepare(
    "SELECT * FROM order_items WHERE order_id = ?"
);

$item_stmt->bind_param("i", $order['id']);
$item_stmt->execute();

$items = $item_stmt->get_result();

while ($item = $items->fetch_assoc()):
?>

<tr>
<td><?php echo htmlspecialchars($item['product_name']); ?></td>
<td><?php echo htmlspecialchars($item['product_code']); ?></td>
<td><?php echo (int)$item['quantity']; ?></td>
<td>₹<?php echo number_format((float)$item['price'], 2); ?></td>
<td>₹<?php echo number_format((float)$item['subtotal'], 2); ?></td>
</tr>

<?php endwhile; ?>

</tbody>
</table>

<p class="total">
Total: ₹<?php echo number_format((float)$order['total_amount'], 2); ?>
</p>

<p>Thank you for shopping!</p>

<div class="no-print">
<button onclick="printBill(<?php echo (int)$order['id']; ?>)">
🖨️ Print Bill
</button>
</div>

</div>

<?php endwhile; ?>

<?php else: ?>

<div class="bill">
<p>No completed orders available.</p>
</div>

<?php endif; ?>

<div class="no-print">

<a href="dashboard.php">← Seller Dashboard</a>

<a href="orders.php">View Orders</a>

</div>

</div>

<script>
function printBill(id) {

    const bills = document.querySelectorAll('.bill');

    bills.forEach(bill => {
        bill.style.display = 'none';
    });

    const selected = document.getElementById('bill-' + id);

    if (selected) {
        selected.style.display = 'block';
        window.print();
    }

    bills.forEach(bill => {
        bill.style.display = 'block';
    });
}
</script>

</body>
</html>
