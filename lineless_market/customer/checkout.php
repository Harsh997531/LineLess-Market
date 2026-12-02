
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "customer") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$user_id = (int)$_SESSION["user_id"];
$message = "";
$order_id = 0;
$success = false;
$show_qr = false;
$show_demo_choices = false;
$show_demo_online = false;

$payment_method = "";
$payment_status = "";
$total = 0;
$verified = false;
$signature = "";
$expected_weight = 0;
$items = [];
$receipt_items = [];
$demo_txn = "";

$upi_id = "";
$upi_name = "";
$qr_image = "";

// Load Admin UPI Settings
$settings_result = $conn->query(
    "SELECT upi_id, upi_name, qr_image
     FROM payment_settings WHERE id = 1"
);

if ($settings_result && $settings_result->num_rows > 0) {
    $settings = $settings_result->fetch_assoc();
    $upi_id = $settings["upi_id"] ?? "";
    $upi_name = $settings["upi_name"] ?? "";
    $qr_image = $settings["qr_image"] ?? "";
}

// Find latest pending basket
$order_stmt = $conn->prepare(
    "SELECT id FROM orders
     WHERE user_id = ? AND order_status = 'Pending'
     ORDER BY id DESC LIMIT 1"
);

$order_stmt->bind_param("i", $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows == 1) {

    $order_id = (int)$order_result->fetch_assoc()["id"];

    $verify_items_stmt = $conn->prepare(
        "SELECT id, product_id, product_name, quantity, weight, weight_unit
         FROM order_items
         WHERE order_id = ?
         ORDER BY product_id, id"
    );

    $verify_items_stmt->bind_param("i", $order_id);
    $verify_items_stmt->execute();
    $verify_items_result = $verify_items_stmt->get_result();

    $signature_items = [];

    while ($item = $verify_items_result->fetch_assoc()) {

        $item["id"] = (int)$item["id"];
        $item["product_id"] = (int)$item["product_id"];
        $item["quantity"] = (int)$item["quantity"];
        $item["weight"] = (float)$item["weight"];
        $item["weight_unit"] = (string)$item["weight_unit"];

        $signature_items[] = [
            "id" => $item["id"],
            "product_id" => $item["product_id"],
            "quantity" => $item["quantity"],
            "weight" => $item["weight"],
            "weight_unit" => $item["weight_unit"]
        ];

        $unit = strtolower(trim($item["weight_unit"]));

        if (in_array($unit, ["g", "gram", "grams"])) {
            $weight_in_grams = $item["weight"];
        } elseif (in_array($unit, ["kg", "kilogram", "kilograms"])) {
            $weight_in_grams = $item["weight"] * 1000;
        } else {
            $weight_in_grams = 0;
        }

        $expected_weight += $weight_in_grams * $item["quantity"];
    }

    $signature = hash("sha256", json_encode($signature_items));

    if (
        isset($_SESSION["weight_verified"]) &&
        $_SESSION["weight_verified"]["order_id"] == $order_id &&
        $_SESSION["weight_verified"]["signature"] == $signature
    ) {
        $verified = true;
    } else {
        unset($_SESSION["weight_verified"]);
        $verified = false;
    }

} else {
    $message = "Your basket is empty or no pending order exists.";
}

// Calculate basket total
if ($order_id > 0) {

    $total_stmt = $conn->prepare(
        "SELECT SUM(subtotal) AS total
         FROM order_items WHERE order_id = ?"
    );

    $total_stmt->bind_param("i", $order_id);
    $total_stmt->execute();

    $total_result = $total_stmt->get_result();
    $total_row = $total_result->fetch_assoc();

    $total = (float)($total_row["total"] ?? 0);
}

// Show real QR
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["show_qr"])) {

    if (!$verified || $order_id <= 0) {
        $message = "Please verify basket weight first.";
    } elseif (empty($qr_image)) {
        $message = "Admin has not uploaded a UPI QR code.";
    } else {
        $show_qr = true;
    }
}

// Show Demo choices
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["show_demo_choices"])) {

    if (!$verified || $order_id <= 0) {
        $message = "Please verify basket weight first.";
    } else {
        $show_demo_choices = true;
    }
}

// Show Demo Online payment screen
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["show_demo_online"])) {

    if (!$verified || $order_id <= 0) {
        $message = "Please verify basket weight first.";
    } else {
        $show_demo_choices = true;
        $show_demo_online = true;
    }
}

// Process order: Real UPI, Cash, Demo Online or Demo Cash
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["confirm_order"])) {

    $payment_method = $_POST["payment_method"] ?? "";

    if (!$verified || $order_id <= 0) {

        $message = "Please verify basket weight before checkout.";

    } elseif (!in_array(
        $payment_method,
        ["UPI", "Cash", "Demo Online", "Demo Cash"],
        true
    )) {

        $message = "Invalid payment method.";

    } elseif ($payment_method == "UPI" && empty($qr_image)) {

        $message = "Admin UPI QR code is not available.";

    } else {

        $conn->begin_transaction();

        try {

            // Lock pending order
            $lock_order = $conn->prepare(
                "SELECT id FROM orders
                 WHERE user_id = ? AND order_status = 'Pending'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );

            $lock_order->bind_param("i", $user_id);
            $lock_order->execute();

            $lock_result = $lock_order->get_result();

            if ($lock_result->num_rows != 1) {
                throw new Exception("Pending order not found.");
            }

            $order_id = (int)$lock_result->fetch_assoc()["id"];

            // Get basket items and lock stock
            $items_stmt = $conn->prepare(
                "SELECT oi.product_id, oi.product_name, oi.quantity,
                        oi.subtotal, p.stock
                 FROM order_items oi
                 INNER JOIN products p ON oi.product_id = p.id
                 WHERE oi.order_id = ? FOR UPDATE"
            );

            $items_stmt->bind_param("i", $order_id);
            $items_stmt->execute();

            $items_result = $items_stmt->get_result();

            if ($items_result->num_rows == 0) {
                throw new Exception("Your basket is empty.");
            }

            $items = [];
            $total = 0;

            while ($item = $items_result->fetch_assoc()) {

                if ((int)$item["quantity"] > (int)$item["stock"]) {
                    throw new Exception(
                        "Insufficient stock for " . $item["product_name"]
                    );
                }

                $items[] = $item;
                $total += (float)$item["subtotal"];
            }

            // Deduct stock
            foreach ($items as $item) {

                $reduce_stock = $conn->prepare(
                    "UPDATE products
                     SET stock = stock - ?
                     WHERE id = ? AND stock >= ?"
                );

                $quantity = (int)$item["quantity"];
                $product_id = (int)$item["product_id"];

                $reduce_stock->bind_param(
                    "iii", $quantity, $product_id, $quantity
                );

                $reduce_stock->execute();

                if ($reduce_stock->affected_rows != 1) {
                    throw new Exception("Stock update failed.");
                }
            }

            // Payment status
            if (
                $payment_method == "Demo Online" ||
                $payment_method == "Demo Cash"
            ) {

                // Simulated payment only
                $payment_status = "Paid";

                $demo_txn = "DEMO-LM-" . strtoupper(substr(
                    bin2hex(random_bytes(5)), 0, 10
                ));

            } elseif ($payment_method == "Cash") {

                $payment_status = "Pending";

            } else {

                // Real UPI QR is NOT automatically verified
                $payment_status = "Pending";
            }

            // Update order
            $update_order = $conn->prepare(
                "UPDATE orders
                 SET total_amount = ?,
                     payment_method = ?,
                     payment_status = ?,
                     order_status = 'Completed'
                 WHERE id = ? AND user_id = ?
                   AND order_status = 'Pending'"
            );

            $update_order->bind_param(
                "dssii",
                $total,
                $payment_method,
                $payment_status,
                $order_id,
                $user_id
            );

            $update_order->execute();

            if ($update_order->affected_rows != 1) {
                throw new Exception("Order update failed.");
            }

            $conn->commit();

            $success = true;
            unset($_SESSION["weight_verified"]);

        } catch (Exception $e) {

            $conn->rollback();
            $message = $e->getMessage();
        }
    }
}

// Receipt items
if ($success) {

    $receipt_stmt = $conn->prepare(
        "SELECT product_name, product_code, price,
                weight, weight_unit, quantity, subtotal
         FROM order_items WHERE order_id = ?"
    );

    $receipt_stmt->bind_param("i", $order_id);
    $receipt_stmt->execute();

    $receipt_items = $receipt_stmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout - LineLess Market</title>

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
    background: #166534;
    color: white;
    padding: 20px;
}

.container {
    max-width: 750px;
    margin: 30px auto;
    padding: 20px;
}

.box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #ddd;
}

button {
    width: 100%;
    padding: 14px;
    margin-top: 15px;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    opacity: 0.92;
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

.message {
    padding: 12px;
    margin-top: 15px;
    border-radius: 7px;
    background: #fee2e2;
    color: #991b1b;
}

.verified {
    padding: 12px;
    margin-top: 15px;
    border-radius: 7px;
    background: #dcfce7;
    color: #166534;
}

.payment-option {
    display: block;
    padding: 17px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 12px;
}

.payment-option:hover {
    background: #f0fdf4;
    border-color: #16a34a;
}

.qr-box {
    text-align: center;
    padding: 20px;
    margin-top: 20px;
    border: 2px solid #16a34a;
    border-radius: 12px;
    background: #f0fdf4;
}

.qr-box img {
    width: 260px;
    max-width: 100%;
    height: auto;
    border-radius: 10px;
    border: 1px solid #ddd;
    background: white;
    padding: 8px;
}

.demo-box {
    background: linear-gradient(145deg, #171717, #3b3020, #171717);
    color: #f5d76e;
    padding: 25px;
    margin-top: 20px;
    border-radius: 16px;
    border: 2px solid #d4af37;
    box-shadow: 0 5px 20px rgba(212,175,55,0.25);
}

.demo-box h2 {
    color: #f5d76e;
    text-align: center;
}

.demo-amount {
    text-align: center;
    font-size: 32px;
    font-weight: bold;
    margin: 20px 0;
    color: #ffe38a;
}

.demo-warning {
    background: #fff3cd;
    color: #856404;
    border-radius: 8px;
    padding: 12px;
    text-align: center;
    margin-top: 15px;
}

.demo-btn {
    background: linear-gradient(135deg, #f5d76e, #d4af37, #b8860b);
    color: #1b1b1b;
    font-size: 16px;
    font-weight: bold;
}

.demo-label {
    display: inline-block;
    background: #d4af37;
    color: #1b1b1b;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: bold;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

.total {
    font-size: 22px;
    font-weight: bold;
    margin-top: 20px;
}

@media print {

    header, .back, button {
        display: none !important;
    }

    body {
        background: white;
    }

    .box {
        box-shadow: none;
    }

}

</style>
</head>

<body>

<header>
<h2>🛒 LineLess Market</h2>
</header>

<div class="container">
<div class="box">

<?php if($success): ?>

<h2>🎉 Order Submitted!</h2>

<p>
<strong>Order ID:</strong>
#<?php echo $order_id; ?>
</p>

<p><strong>Payment Method:</strong>

<?php
if ($payment_method == "Demo Online") {
    echo "Demo Online";
} elseif ($payment_method == "Demo Cash") {
    echo "Demo Cash";
} elseif ($payment_method == "UPI") {
    echo "Real UPI QR";
} else {
    echo "Cash";
}
?>

</p>

<p>
<strong>Payment Status:</strong>
<?php echo htmlspecialchars($payment_status); ?>
</p>

<p><strong>Order Status:</strong> Completed</p>

<hr>

<?php if($payment_method == "Demo Online" || $payment_method == "Demo Cash"): ?>

<div class="demo-box">

    <h2>🎉 DEMO PAYMENT SUCCESS!</h2>

    <div class="demo-amount">
        ₹<?php echo number_format($total, 2); ?>
    </div>

    <p style="text-align:center">
        <span class="demo-label">🧪 DEMO PAID</span>
    </p>

    <p style="text-align:center;color:white">
        No real money was transferred.
    </p>

    <p style="text-align:center">
        <strong>Payment Mode:</strong>
        <?php echo htmlspecialchars($payment_method); ?>
    </p>

    <p style="text-align:center">
        <strong>Demo Transaction ID:</strong><br>
        <?php echo htmlspecialchars($demo_txn); ?>
    </p>

</div>

<?php elseif($payment_method == "UPI"): ?>

<div class="message">
📲 Real UPI payment submitted. Payment is still Pending verification.
Do not consider this payment Paid until the money is verified.
</div>

<?php else: ?>

<div style="color:#b45309;margin-top:15px">
💵 Cash payment is pending Seller confirmation.
</div>

<?php endif; ?>

<h3>🧾 Receipt</h3>

<table>

<thead>
<tr>
<th>Product</th>
<th>Qty</th>
<th>Price</th>
<th>Subtotal</th>
</tr>
</thead>

<tbody>

<?php foreach($receipt_items as $item): ?>

<tr>

<td>
<?php echo htmlspecialchars($item["product_name"]); ?><br>
<small>
<?php echo htmlspecialchars($item["product_code"]); ?>
</small>
</td>

<td><?php echo (int)$item["quantity"]; ?></td>

<td>
₹<?php echo number_format((float)$item["price"], 2); ?>
</td>

<td>
₹<?php echo number_format((float)$item["subtotal"], 2); ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>

<div class="total">
Total: ₹<?php echo number_format($total, 2); ?>
</div>

<?php if($payment_method == "Demo Online" || $payment_method == "Demo Cash"): ?>

<p style="color:#b8860b;font-weight:bold">
🧪 DEMO TRANSACTION - NO REAL MONEY
</p>

<?php endif; ?>

<button onclick="window.print()" style="background:#16a34a;color:white">
🖨️ Print Bill
</button>

<a href="dashboard.php" class="back">
Customer Dashboard
</a>

<?php else: ?>

<h2>💳 Checkout</h2>

<?php if($message != ""): ?>

<div class="message">
<?php echo htmlspecialchars($message); ?>
</div>

<?php endif; ?>

<?php if($order_id > 0 && $verified): ?>

<div class="verified">

<strong>✓ Basket Weight Verified</strong><br>

Expected Weight:
<?php echo number_format($expected_weight, 2); ?> g

</div>

<p>
<strong>Order Amount:</strong>
₹<?php echo number_format($total, 2); ?>
</p>

<?php if($show_demo_choices): ?>

<div class="demo-box">

<h2>🧪 DEMO PAYMENT</h2>

<div class="demo-amount">
₹<?php echo number_format($total, 2); ?>
</div>

<div class="demo-warning">
DEMO ONLY - NO REAL MONEY
</div>

<?php if($show_demo_online): ?>

<h3 style="text-align:center;color:#f5d76e">
💳 Demo Online Payment
</h3>

<p style="text-align:center;color:white">
Simulated Online Payment
</p>

<form method="POST">

<input type="hidden" name="payment_method"
       value="Demo Online">

<button type="submit"
        name="confirm_order"
        value="1"
        class="demo-btn">
💳 Pay Now (Demo)
</button>

</form>

<?php else: ?>

<h3 style="text-align:center;color:#f5d76e">
Choose Payment Type
</h3>

<form method="POST">

<button type="submit"
        name="show_demo_online"
        value="1"
        class="demo-btn">
💳 Online
</button>

</form>

<form method="POST">

<input type="hidden" name="payment_method"
       value="Demo Cash">

<button type="submit"
        name="confirm_order"
        value="1"
        style="background:#2563eb;color:white">
💵 Cash
</button>

</form>

<?php endif; ?>

<form method="POST">

<button type="submit"
        style="background:#64748b;color:white">
↩ Back
</button>

</form>

</div>

<?php elseif($show_qr): ?>

<div class="qr-box">

<h2>📲 Real UPI Payment</h2>

<p>
<strong>Amount:</strong>
₹<?php echo number_format($total, 2); ?>
</p>

<?php
$qr_display_path = "../" . ltrim($qr_image, "/\\");
?>

<img src="<?php echo htmlspecialchars($qr_display_path); ?>"
     alt="Admin UPI QR Code">

<?php if($upi_name != ""): ?>

<p>
<strong>Receiver:</strong>
<?php echo htmlspecialchars($upi_name); ?>
</p>

<?php endif; ?>

<?php if($upi_id != ""): ?>

<p>
<strong>UPI ID:</strong>
<?php echo htmlspecialchars($upi_id); ?>
</p>

<?php endif; ?>

<p>
Scan using BHIM, PhonePe, Google Pay, Paytm or another UPI app.
</p>

<div class="message">

After paying, submit your order. Payment will remain Pending
until Admin/Seller verifies the actual payment.

</div>

<form method="POST">

<input type="hidden" name="payment_method" value="UPI">

<button type="submit"
        name="confirm_order"
        value="1"
        style="background:#166534;color:white">
📦 Submit Order - Payment Verification Pending
</button>

</form>

<form method="POST">

<button type="submit"
        name="show_qr"
        value="1"
        style="background:#64748b;color:white">
↩ Back to QR
</button>

</form>

</div>

<?php else: ?>

<p><strong>Choose Payment Method:</strong></p>

<div class="payment-option">

<strong>📲 Real Online Payment</strong><br>

<small>BHIM | PhonePe | Google Pay | Paytm</small>

<form method="POST">

<button type="submit"
        name="show_qr"
        value="1"
        style="background:#166534;color:white">
Show Admin QR
</button>

</form>

</div>

<div class="payment-option">

<strong>✨ Gold Demo Payment</strong><br>

<small>🧪 Testing only - No real money</small>

<form method="POST">

<button type="submit"
        name="show_demo_choices"
        value="1"
        class="demo-btn">
🧪 Choose Demo Payment
</button>

</form>

</div>

<div class="payment-option">

<strong>💵 Cash Payment</strong><br>

<small>Pay cash to Seller</small>

<form method="POST">

<input type="hidden" name="payment_method"
       value="Cash">

<button type="submit"
        name="confirm_order"
        value="1"
        style="background:#334155;color:white">
Place Cash Order
</button>

</form>

</div>

<?php endif; ?>

<?php elseif($order_id > 0): ?>

<div class="message">
Weight verification is required before checkout.
</div>

<p>
Expected Weight:
<?php echo number_format($expected_weight, 2); ?> g
</p>

<a href="weight_check.php"
   class="back"
   style="background:#16a34a">
⚖️ Verify Basket Weight
</a>

<?php endif; ?>

<a href="cart.php" class="back">
← Back to Basket
</a>

<a href="dashboard.php" class="back">
Dashboard
</a>

<?php endif; ?>

</div>
</div>

</body>
</html>
