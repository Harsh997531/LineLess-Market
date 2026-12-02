
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "customer") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$user_id = (int)$_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT * FROM orders
     WHERE user_id = ? AND order_status = 'Pending'
     ORDER BY id DESC LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();

$items = null;

if ($order) {

    $order_id = (int)$order["id"];

    $item_stmt = $conn->prepare(
        "SELECT * FROM order_items WHERE order_id = ?"
    );

    $item_stmt->bind_param("i", $order_id);
    $item_stmt->execute();

    $items = $item_stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Basket - LineLess Market</title>

<style>

*{
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    margin:0;
    background:#f1f5f9;
    color:#1e293b;
}

header{
    background:#166534;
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
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,td{
    border:1px solid #ddd;
    padding:13px;
    text-align:left;
}

th{
    background:#166534;
    color:white;
}

.total{
    text-align:right;
    margin-top:20px;
    font-size:24px;
    font-weight:bold;
    color:#166534;
}

.empty{
    padding:25px;
    background:#f8fafc;
    border-radius:8px;
    text-align:center;
    color:#64748b;
}

.btn{
    display:inline-block;
    color:white;
    padding:13px 18px;
    border-radius:8px;
    text-decoration:none;
    margin-top:15px;
    text-align:center;
    font-weight:bold;
    transition:.2s;
}

.btn:hover{
    opacity:.90;
    transform:translateY(-1px);
}

.dashboard{
    background:#334155;
}

.products{
    background:#2563eb;
}

.scan{
    background:#0d9488;
}

.checkout{
    background:#16a34a;
}

.button-container{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-top:25px;
}

.button-container .btn{
    margin-top:0;
}

@media(max-width:700px){

    .container{
        padding:12px;
    }

    .box{
        padding:15px;
    }

    table{
        min-width:600px;
    }

    .button-container{
        flex-direction:column;
    }

    .button-container .btn{
        width:100%;
    }

}

</style>

</head>

<body>

<header>
<h2>🛒 LineLess Market - My Basket</h2>
</header>

<div class="container">

<div class="box">

<h2>My Shopping Basket</h2>

<?php if($order && $items && $items->num_rows > 0): ?>

<table>

<thead>
<tr>
<th>Product</th>
<th>Price</th>
<th>Quantity</th>
<th>Subtotal</th>
</tr>
</thead>

<tbody>

<?php
$total = 0;
?>

<?php while($row = $items->fetch_assoc()): ?>

<?php $total += (float)$row["subtotal"]; ?>

<tr>

<td>
<?php echo htmlspecialchars($row["product_name"]); ?>
</td>

<td>
₹<?php echo number_format((float)$row["price"],2); ?>
</td>

<td>
<?php echo (int)$row["quantity"]; ?>
</td>

<td>
₹<?php echo number_format((float)$row["subtotal"],2); ?>
</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

<div class="total">
Total: ₹<?php echo number_format($total,2); ?>
</div>

<?php else: ?>

<div class="empty">

<h3>🛒 Your Basket is Empty</h3>

<p>Scan or select products to start shopping.</p>

</div>

<?php endif; ?>

<!-- Navigation Buttons -->

<div class="button-container">

<a href="scan.php" class="btn scan">
📷 Scan More Products
</a>

<a href="products.php" class="btn products">
🛍️ View Products
</a>

<?php if($order && $items && $items->num_rows > 0): ?>

<a href="checkout.php" class="btn checkout">
💳 Proceed to Checkout / Pay
</a>

<?php endif; ?>

<a href="dashboard.php" class="btn dashboard">
← Dashboard
</a>

</div>

</div>
</div>

</body>
</html>
