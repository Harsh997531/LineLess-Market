
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "seller") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$message = "";
$message_type = "";
$selected_customer = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $selected_customer = (int)($_POST["customer_id"] ?? 0);
    $product_code = trim($_POST["product_code"] ?? "");

    if ($selected_customer <= 0 || $product_code == "") {

        $message = "Select customer and scan product.";
        $message_type = "error";

    } else {

        // Check customer
        $customer_stmt = $conn->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'customer'"
        );
        $customer_stmt->bind_param("i", $selected_customer);
        $customer_stmt->execute();
        $customer_result = $customer_stmt->get_result();

        // Check product
        $product_stmt = $conn->prepare(
            "SELECT * FROM products WHERE product_code = ?"
        );
        $product_stmt->bind_param("s", $product_code);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();

        if ($customer_result->num_rows != 1) {

            $message = "Customer not found.";
            $message_type = "error";

        } elseif ($product_result->num_rows != 1) {

            $message = "Product code not found.";
            $message_type = "error";

        } else {

            $product = $product_result->fetch_assoc();

            if ($product["stock"] <= 0) {

                $message = "Product out of stock.";
                $message_type = "error";

            } else {

                // Find pending order
                $order_stmt = $conn->prepare(
                    "SELECT id FROM orders
                     WHERE user_id = ? AND order_status = 'Pending'
                     ORDER BY id DESC LIMIT 1"
                );

                $order_stmt->bind_param("i", $selected_customer);
                $order_stmt->execute();
                $order_result = $order_stmt->get_result();

                if ($order_result->num_rows > 0) {

                    $order = $order_result->fetch_assoc();
                    $order_id = (int)$order["id"];

                } else {

                    // Create order
                    $create_order = $conn->prepare(
                        "INSERT INTO orders (user_id, total_amount, order_status)
                         VALUES (?, 0, 'Pending')"
                    );

                    $create_order->bind_param("i", $selected_customer);
                    $create_order->execute();

                    $order_id = $conn->insert_id;
                }

                $product_id = (int)$product["id"];

                // Check existing product
                $existing_stmt = $conn->prepare(
                    "SELECT id, quantity FROM order_items
                     WHERE order_id = ? AND product_id = ?"
                );

                $existing_stmt->bind_param("ii", $order_id, $product_id);
                $existing_stmt->execute();
                $existing_result = $existing_stmt->get_result();

                if ($existing_result->num_rows > 0) {

                    $item = $existing_result->fetch_assoc();
                    $new_quantity = (int)$item["quantity"] + 1;

                    $update_item = $conn->prepare(
                        "UPDATE order_items
                         SET quantity = ?, subtotal = price * ?
                         WHERE id = ?"
                    );

                    $update_item->bind_param(
                        "iii",
                        $new_quantity,
                        $new_quantity,
                        $item["id"]
                    );

                    $update_item->execute();

                } else {

                    $quantity = 1;
                    $subtotal = (float)$product["price"];

                    $insert_item = $conn->prepare(
                        "INSERT INTO order_items
                        (order_id, product_id, product_name, product_code,
                        price, weight, weight_unit, quantity, subtotal, added_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'seller')"
                    );

                    $insert_item->bind_param(
                        "iissddsid",
                        $order_id,
                        $product_id,
                        $product["product_name"],
                        $product["product_code"],
                        $product["price"],
                        $product["weight"],
                        $product["weight_unit"],
                        $quantity,
                        $subtotal
                    );

                    $insert_item->execute();
                }

                // Calculate total
                $total_stmt = $conn->prepare(
                    "SELECT SUM(subtotal) AS total
                     FROM order_items WHERE order_id = ?"
                );

                $total_stmt->bind_param("i", $order_id);
                $total_stmt->execute();
                $total_row = $total_stmt->get_result()->fetch_assoc();

                $total = (float)$total_row["total"];

                $update_order = $conn->prepare(
                    "UPDATE orders SET total_amount = ? WHERE id = ?"
                );

                $update_order->bind_param("di", $total, $order_id);
                $update_order->execute();

                $message = $product["product_name"] .
                           " added to customer basket successfully!";
                $message_type = "success";
            }
        }
    }
}

// Fetch customers
$customers_result = $conn->query(
    "SELECT id, name, email FROM users
     WHERE role = 'customer'
     ORDER BY name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Seller QR Scanner - LineLess Market</title>

<script src="https://unpkg.com/html5-qrcode"></script>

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
    max-width: 550px;
    margin: 30px auto;
    padding: 20px;
}

.box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #ddd;
}

input, select, button {
    width: 100%;
    padding: 13px;
    margin-top: 15px;
    border-radius: 7px;
    border: 1px solid #ccc;
}

button {
    background: #2563eb;
    color: white;
    border: none;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

#reader {
    margin-top: 20px;
    width: 100%;
}

.message {
    padding: 12px;
    margin-top: 15px;
    border-radius: 7px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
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
<h2>🛒 LineLess Market - Seller</h2>
</header>

<div class="container">
<div class="box">

<h2>📷 Seller QR Scanner</h2>

<p>Select customer first, then scan the product QR.</p>

<?php if($message != ""): ?>
<div class="message <?php echo $message_type; ?>">
<?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form method="POST" id="productForm">

<label>Select Customer</label>

<select name="customer_id" id="customer_id" required>

<option value="">-- Select Customer --</option>

<?php while($customer = $customers_result->fetch_assoc()): ?>

<option
value="<?php echo $customer["id"]; ?>"
<?php if($selected_customer == $customer["id"]) echo "selected"; ?>
>

<?php echo htmlspecialchars(
    $customer["name"] . " - " . $customer["email"]
); ?>

</option>

<?php endwhile; ?>

</select>

<label>Product Code</label>

<input
type="text"
name="product_code"
id="product_code"
placeholder="Enter or scan code e.g. P1001"
required
>

<button type="submit">
Add to Customer Basket
</button>

</form>

<button type="button" onclick="startScanner()">
Start Camera
</button>

<button type="button" onclick="stopScanner()" style="background:#dc2626">
Stop Camera
</button>

<div id="reader"></div>

<a href="orders.php" class="back">
View Orders
</a>

<a href="dashboard.php" class="back">
← Seller Dashboard
</a>

</div>
</div>

<script>

let scanner = null;
let scanning = false;
let processing = false;

async function startScanner() {

    if (typeof Html5Qrcode === "undefined") {
        alert("Scanner library load झाली नाही. Internet तपासा.");
        return;
    }

    const customer = document.getElementById("customer_id").value;

    if (customer === "") {
        alert("आधी Customer निवडा.");
        return;
    }

    if (scanning || processing) {
        return;
    }

    scanner = new Html5Qrcode("reader");

    try {

        scanning = true;

        await scanner.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: { width: 220, height: 220 }
            },

            async function(decodedText) {

                if (processing) return;

                processing = true;

                document.getElementById("product_code").value =
                    decodedText.trim();

                try {
                    await scanner.stop();
                } catch(e) {}

                scanning = false;

                document.getElementById("productForm").submit();
            },

            function(error) {
                // Ignore scan errors
            }

        );

    } catch(error) {

        scanning = false;
        processing = false;

        alert("Camera सुरू होत नाही. Camera permission तपासा.");
    }
}

async function stopScanner() {

    if (scanner && scanning) {

        try {

            await scanner.stop();
            scanning = false;
            processing = false;

        } catch(error) {

            alert("Camera stop झाला नाही.");
        }
    }
}

</script>

</body>
</html>
