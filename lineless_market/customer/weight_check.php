<?php
session_start();

if (!isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] != "customer" && $_SESSION["user_role"] != "seller")) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$role = $_SESSION["user_role"];
$user_id = (int)$_SESSION["user_id"];

$message = "";
$success = false;
$expected_weight = 0;
$actual_weight = "";
$order_id = 0;
$signature = "";
$items = [];
$selected_customer = "";
$pending_orders = [];

// Seller: fetch pending customer orders
if ($role == "seller") {

    $list_stmt = $conn->prepare(
        "SELECT o.id, o.user_id, u.name
         FROM orders o
         JOIN users u ON o.user_id = u.id
         WHERE o.order_status = 'Pending'
         AND u.role = 'customer'
         ORDER BY o.id DESC"
    );

    $list_stmt->execute();
    $list_result = $list_stmt->get_result();

    while ($row = $list_result->fetch_assoc()) {
        $pending_orders[] = $row;
    }

    $order_id = (int)($_GET["order_id"] ?? $_POST["order_id"] ?? 0);

    if ($order_id > 0) {

        $check_stmt = $conn->prepare(
            "SELECT o.id, o.user_id, u.name
             FROM orders o
             JOIN users u ON o.user_id = u.id
             WHERE o.id = ? AND o.order_status = 'Pending'
             AND u.role = 'customer'
             LIMIT 1"
        );

        $check_stmt->bind_param("i", $order_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows == 1) {
            $selected_order = $check_result->fetch_assoc();
            $selected_customer = $selected_order["name"];
        } else {
            $order_id = 0;
            $message = "Selected pending order was not found.";
        }
    }

} else {

    // Customer: find own latest pending order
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
    }
}

// Fetch selected basket
if ($order_id > 0) {

    if ($role == "customer") {

        $owner_stmt = $conn->prepare(
            "SELECT id FROM orders
             WHERE id = ? AND user_id = ? AND order_status = 'Pending'
             LIMIT 1"
        );

        $owner_stmt->bind_param("ii", $order_id, $user_id);
        $owner_stmt->execute();

        if ($owner_stmt->get_result()->num_rows != 1) {
            $order_id = 0;
        }
    }

    if ($order_id > 0) {

        $items_stmt = $conn->prepare(
            "SELECT id, product_id, product_name, quantity,
                    weight, weight_unit
             FROM order_items
             WHERE order_id = ?
             ORDER BY product_id, id"
        );

        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();

        $signature_items = [];
        $unsupported = false;

        while ($item = $items_result->fetch_assoc()) {

            $item["id"] = (int)$item["id"];
            $item["product_id"] = (int)$item["product_id"];
            $item["quantity"] = (int)$item["quantity"];
            $item["weight"] = (float)$item["weight"];
            $item["weight_unit"] = (string)$item["weight_unit"];

            $items[] = $item;

            $signature_items[] = [
                "id" => $item["id"],
                "product_id" => $item["product_id"],
                "quantity" => $item["quantity"],
                "weight" => $item["weight"],
                "weight_unit" => $item["weight_unit"]
            ];

            // Convert to grams
            $unit = strtolower(trim($item["weight_unit"]));

            if ($unit == "g" || $unit == "gram" || $unit == "grams") {
                $weight_in_grams = $item["weight"];
            } elseif ($unit == "kg" || $unit == "kilogram" || $unit == "kilograms") {
                $weight_in_grams = $item["weight"] * 1000;
            } else {
                $message = "Unsupported weight unit for " . $item["product_name"];
                $weight_in_grams = 0;
                $unsupported = true;
            }

            $expected_weight += $weight_in_grams * $item["quantity"];
        }

        $signature = hash("sha256", json_encode($signature_items));

        // Process verification
        if ($_SERVER["REQUEST_METHOD"] == "POST" && $message == "") {

            $actual_weight = $_POST["actual_weight"] ?? "";

            if (!is_numeric($actual_weight) || $actual_weight < 0) {

                $message = "Please enter a valid actual weight.";

            } elseif ($unsupported) {

                $message = "Cannot verify basket because of unsupported weight unit.";

            } else {

                $actual_weight = (float)$actual_weight;
                $difference = abs($expected_weight - $actual_weight);

                // 5 gram tolerance
                if ($difference <= 5) {

                    $success = true;
                    $message = "Basket Weight Verified Successfully!";

                    if ($role == "customer") {
                        $_SESSION["weight_verified"] = [
                            "order_id" => $order_id,
                            "signature" => $signature,
                            "verified_at" => time()
                        ];
                    }

                } else {

                    if ($role == "customer") {
                        unset($_SESSION["weight_verified"]);
                    }

                    $message = "Weight Mismatch! Expected " .
                        number_format($expected_weight, 2) .
                        " g but actual weight is " .
                        number_format($actual_weight, 2) . " g.";
                }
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

<title>Weight Verification - LineLess Market</title>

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
    background:#166534;
    color:white;
    padding:20px;
}

.container{
    max-width:800px;
    margin:30px auto;
    padding:20px;
}

.box{
    background:white;
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,td{
    padding:10px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

select,input[type="number"]{
    width:100%;
    padding:12px;
    margin-top:10px;
    border:1px solid #ccc;
    border-radius:7px;
}

button,.back,.pay-button{
    display:inline-block;
    width:100%;
    padding:13px;
    margin-top:15px;
    background:#16a34a;
    color:white;
    border:none;
    border-radius:7px;
    text-decoration:none;
    text-align:center;
    cursor:pointer;
    font-weight:bold;
}

.back{
    background:#334155;
}

.pay-button{
    background:#166534;
}

.message{
    padding:12px;
    margin-top:15px;
    border-radius:7px;
    background:#fee2e2;
    color:#991b1b;
}

.success{
    padding:15px;
    margin-top:15px;
    border-radius:7px;
    background:#dcfce7;
    color:#166534;
}

.payment-box{
    background:#f0fdf4;
    border:2px solid #16a34a;
    border-radius:10px;
    padding:20px;
    margin-top:20px;
}

.payment-box h3{
    margin-bottom:10px;
    color:#166534;
}

</style>

</head>

<body>

<header>
<h2>⚖️ LineLess Market - Weight Check</h2>
</header>

<div class="container">
<div class="box">

<h2>Basket Weight Verification</h2>

<?php if($role == "seller"): ?>

<h3>Select Customer Order</h3>

<?php if(count($pending_orders) > 0): ?>

<form method="GET">

<select name="order_id" required>

<option value="">-- Select Pending Customer Order --</option>

<?php foreach($pending_orders as $po): ?>

<option value="<?php echo (int)$po["id"]; ?>"
<?php echo ($order_id == (int)$po["id"]) ? "selected" : ""; ?>>

Order #<?php echo (int)$po["id"]; ?> -
<?php echo htmlspecialchars($po["name"]); ?>

</option>

<?php endforeach; ?>

</select>

<button type="submit">View Customer Basket</button>

</form>

<?php else: ?>

<div class="message">
No pending customer orders available.
</div>

<?php endif; ?>

<?php endif; ?>

<?php if($order_id > 0 && count($items) > 0): ?>

<p><strong>Order ID:</strong> #<?php echo $order_id; ?></p>

<?php if($role == "seller"): ?>
<p><strong>Customer:</strong> <?php echo htmlspecialchars($selected_customer); ?></p>
<?php endif; ?>

<h3>Basket Items</h3>

<table>
<thead>
<tr>
<th>Product</th>
<th>Qty</th>
<th>Weight</th>
</tr>
</thead>

<tbody>

<?php foreach($items as $item): ?>
<tr>

<td><?php echo htmlspecialchars($item["product_name"]); ?></td>

<td><?php echo (int)$item["quantity"]; ?></td>

<td>
<?php echo htmlspecialchars((string)$item["weight"]); ?>
<?php echo htmlspecialchars($item["weight_unit"]); ?>
</td>

</tr>
<?php endforeach; ?>

</tbody>
</table>

<h3>
Expected Weight:
<?php echo number_format($expected_weight,2); ?> g
</h3>

<?php if($message != ""): ?>

<div class="<?php echo $success ? 'success' : 'message'; ?>">
<?php echo htmlspecialchars($message); ?>
</div>

<?php endif; ?>

<?php if(!$success): ?>

<form method="POST">

<input type="hidden" name="order_id"
value="<?php echo $order_id; ?>">

<label for="actual_weight">
<strong>Enter Actual Weight (grams)</strong>
</label>

<input
type="number"
step="0.01"
min="0"
name="actual_weight"
id="actual_weight"
value="<?php echo htmlspecialchars((string)$actual_weight); ?>"
placeholder="Enter actual weight in grams"
required
>

<p style="margin-top:10px;color:#64748b">
Allowed difference: 5 grams
</p>

<button type="submit">Verify Basket Weight</button>

</form>

<?php endif; ?>

<?php if($success && $role == "customer"): ?>

<div class="payment-box">

<h3>✅ Weight Verified Successfully!</h3>

<p>Your basket is verified. You can now proceed to payment.</p>

<a href="checkout.php" class="pay-button">
💳 Proceed to PhonePe / Cash Payment
</a>

</div>

<?php endif; ?>

<?php else: ?>

<?php if($role == "customer"): ?>

<div class="message">
<?php echo htmlspecialchars($message ?: "No pending basket found. Please add products first."); ?>
</div>

<?php endif; ?>

<?php endif; ?>

<?php if($role == "customer"): ?>

<a href="cart.php" class="back">← Back to Basket</a>
<a href="dashboard.php" class="back">Customer Dashboard</a>

<?php else: ?>

<a href="../seller/dashboard.php" class="back">Seller Dashboard</a>

<?php endif; ?>

</div>
</div>

</body>
</html>