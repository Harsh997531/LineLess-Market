
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "customer") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$user_id = (int)$_SESSION["user_id"];
$order_id = isset($_GET["order_id"]) ? (int)$_GET["order_id"] : 0;

if ($order_id <= 0) {
    exit("Invalid Order ID.");
}

// Fetch only the logged-in customer's order
$stmt = $conn->prepare(
    "SELECT id, total_amount, payment_status, order_status
     FROM orders
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    exit("Order not found.");
}

$qrPath = "../uploads/payment_qr/admin_qr.webp";
$qrExists = file_exists(__DIR__ . "/../uploads/payment_qr/admin_qr.webp");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $message = "Payment claim submitted. Payment will remain pending until verified by the seller or admin.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>UPI Payment</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #f3f5f9;
}

.container {
    max-width: 480px;
    margin: 25px auto;
    padding: 25px;
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(0,0,0,.08);
}

h2, h3 {
    text-align: center;
}

.amount {
    text-align: center;
    color: #198754;
    font-size: 28px;
    font-weight: bold;
}

.qr {
    display: block;
    width: 100%;
    max-width: 300px;
    margin: 20px auto;
    border: 1px solid #ddd;
    border-radius: 10px;
}

.info {
    background: #f1f7ff;
    padding: 15px;
    border-radius: 10px;
    line-height: 1.7;
}

.warning {
    background: #fff3cd;
    color: #856404;
    padding: 12px;
    border-radius: 10px;
    line-height: 1.5;
}

button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #198754;
    color: white;
    font-size: 16px;
    cursor: pointer;
    margin-top: 15px;
}

button:hover {
    background: #146c43;
}

.back {
    text-decoration: none;
    color: #2563eb;
}
</style>
</head>

<body>

<div class="container">

<a class="back" href="dashboard.php">← Dashboard</a>

<h2>💳 UPI Payment</h2>

<p class="amount">
₹<?= number_format((float)$order["total_amount"], 2) ?>
</p>

<p style="text-align:center;">
Order #<?= (int)$order["id"] ?>
</p>

<?php if ($qrExists): ?>

<img class="qr"
     src="<?= htmlspecialchars($qrPath) ?>"
     alt="Admin UPI QR Code">

<?php else: ?>

<div class="warning">
Admin UPI QR Code is not uploaded in the project folder.
</div>

<?php endif; ?>

<div class="info">
<strong>Payment Instructions:</strong>

<ol>
<li>PhonePe, Google Pay, BHIM किंवा इतर UPI App उघडा.</li>
<li>Scan QR पर्याय निवडा.</li>
<li>वरील Admin QR Code scan करा.</li>
<li>रक्कम तपासा आणि ₹<?= number_format((float)$order["total_amount"], 2) ?> भरा.</li>
<li>Receiver Name तपासून payment confirm करा.</li>
<li>Payment झाल्यानंतर खालील button वापरा.</li>
</ol>
</div>

<div class="warning" style="margin-top:15px;">
Payment केल्याचा Screenshot हा payment proof नाही.
Admin/Seller ने वास्तविक payment तपासल्याशिवाय Order Paid होणार नाही.
</div>

<?php if ($message != ""): ?>
<div class="info" style="margin-top:15px;">
<?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<?php if ($order["payment_status"] !== "Paid"): ?>

<form method="POST">
<button type="submit">
I Have Paid – Request Verification
</button>
</form>

<?php else: ?>

<div class="info">
Payment already marked as Paid.
</div>

<?php endif; ?>

</div>

</body>
</html>
