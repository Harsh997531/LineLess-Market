<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "customer") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$user_id = (int)$_SESSION["user_id"];

/* Flash message */
$message = "";
$message_type = "";

if (isset($_SESSION["product_message"])) {
    $message = $_SESSION["product_message"];
    $message_type = $_SESSION["product_message_type"];
    unset($_SESSION["product_message"], $_SESSION["product_message_type"]);
}

/* Get pending basket */
function getPendingOrder($conn, $user_id) {
    $stmt = $conn->prepare(
        "SELECT id FROM orders
         WHERE user_id = ? AND order_status = 'Pending'
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return (int)$result->fetch_assoc()["id"];
    }

    return 0;
}

/* Add Product to Basket */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_to_basket"])) {

    $product_id = (int)$_POST["product_id"];

    if ($product_id > 0) {

        $product_stmt = $conn->prepare(
            "SELECT * FROM products WHERE id = ?"
        );

        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();

        $product_result = $product_stmt->get_result();

        if ($product_result->num_rows == 1) {

            $product = $product_result->fetch_assoc();

            if ((int)$product["stock"] <= 0) {

                $_SESSION["product_message"] = "Product out of stock!";
                $_SESSION["product_message_type"] = "error";

            } else {

                $order_id = getPendingOrder($conn, $user_id);

                /* Create pending order if not exists */
                if ($order_id == 0) {

                    $create_order = $conn->prepare(
                        "INSERT INTO orders
                        (user_id, total_amount, order_status)
                        VALUES (?, 0, 'Pending')"
                    );

                    $create_order->bind_param("i", $user_id);
                    $create_order->execute();

                    $order_id = (int)$conn->insert_id;
                }

                $existing_stmt = $conn->prepare(
                    "SELECT id, quantity FROM order_items
                     WHERE order_id = ? AND product_id = ?"
                );

                $existing_stmt->bind_param(
                    "ii",
                    $order_id,
                    $product_id
                );

                $existing_stmt->execute();

                $existing_result = $existing_stmt->get_result();

                $current_quantity = 0;
                $item_id = 0;

                if ($existing_result->num_rows > 0) {

                    $existing_item = $existing_result->fetch_assoc();

                    $current_quantity = (int)$existing_item["quantity"];
                    $item_id = (int)$existing_item["id"];
                }

                /* Stock validation */
                if ($current_quantity >= (int)$product["stock"]) {

                    $_SESSION["product_message"] =
                        "Maximum available stock already added to basket!";

                    $_SESSION["product_message_type"] = "error";

                } else {

                    if ($existing_result->num_rows > 0) {

                        $new_quantity = $current_quantity + 1;

                        $update_item = $conn->prepare(
                            "UPDATE order_items
                             SET quantity = ?, subtotal = price * ?
                             WHERE id = ? AND order_id = ?"
                        );

                        $update_item->bind_param(
                            "iiii",
                            $new_quantity,
                            $new_quantity,
                            $item_id,
                            $order_id
                        );

                        $update_item->execute();

                    } else {

                        $quantity = 1;
                        $subtotal = (float)$product["price"];

                        $insert_item = $conn->prepare(
                            "INSERT INTO order_items
                            (order_id, product_id, product_name,
                            product_code, price, weight,
                            weight_unit, quantity, subtotal, added_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'customer')"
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

                    /* Recalculate total */
                    $total_stmt = $conn->prepare(
                        "SELECT COALESCE(SUM(subtotal),0) AS total
                         FROM order_items WHERE order_id = ?"
                    );

                    $total_stmt->bind_param("i", $order_id);
                    $total_stmt->execute();

                    $total = (float)$total_stmt->get_result()
                        ->fetch_assoc()["total"];

                    $update_order = $conn->prepare(
                        "UPDATE orders SET total_amount = ?
                         WHERE id = ?"
                    );

                    $update_order->bind_param(
                        "di",
                        $total,
                        $order_id
                    );

                    $update_order->execute();

                    $_SESSION["product_message"] =
                        $product["product_name"] .
                        " added successfully to your basket!";

                    $_SESSION["product_message_type"] = "success";
                }
            }

        } else {

            $_SESSION["product_message"] = "Product not found!";
            $_SESSION["product_message_type"] = "error";
        }

    } else {

        $_SESSION["product_message"] = "Invalid product!";
        $_SESSION["product_message_type"] = "error";
    }

    /* Prevent duplicate submission on refresh */
    /* FIXED: products.php instead of product.php */
    header("Location: products.php");
    exit();
}

/* Product list */
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");

/* Price per kg */
function pricePerKg($price, $weight, $unit) {

    $weight = (float)$weight;
    $price = (float)$price;
    $unit = strtolower(trim($unit));

    if ($weight <= 0) return 0;

    if (in_array($unit, ["g", "gram", "grams"])) {
        return ($price / $weight) * 1000;
    }

    if (in_array($unit, ["kg", "kilogram"])) {
        return $price / $weight;
    }

    return 0;
}

/* Product Images */
function getProductImage($name) {

    $images = [
        "Parle Biscuits"=>"parle.jpg",
        "Maggi"=>"maggi.jpg",
        "Dairy Milk"=>"dairy_milk.jpg",
        "Lays Chips"=>"lays.jpg",
        "Kurkure"=>"kurkure.jpg",
        "Oreo Biscuits"=>"oreo.jpg",
        "Colgate"=>"colgate.jpg",
        "Lux Soap"=>"lux.jpg",
        "Nescafe"=>"nescafe.jpg",
        "Good Day Biscuits"=>"goodday.jpg"
    ];

    return isset($images[$name])
        ? "../assets/images/products/".$images[$name]
        : "../assets/images/products/default.jpg";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Products - LineLess Market</title>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<style>

*{box-sizing:border-box;font-family:Arial,sans-serif}

body{
    margin:0;
    background:#f1f5f9;
    color:#1e293b
}

header{
    background:#166534;
    color:white;
    padding:20px
}

.container{
    max-width:1200px;
    margin:30px auto;
    padding:20px
}

.back{
    display:inline-block;
    background:#334155;
    color:white;
    padding:10px 15px;
    border-radius:7px;
    text-decoration:none;
    margin-bottom:20px
}

.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:25px
}

.card{
    background:white;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 4px 15px rgba(0,0,0,.08)
}

.product-image{
    width:100%;
    height:240px;
    object-fit:contain;
    background:white;
    padding:15px
}

.card-content{
    padding:18px
}

.card h3{
    color:#166534;
    margin:0 0 8px;
    font-size:21px
}

.code{
    font-size:13px;
    color:#64748b
}

.price{
    font-size:25px;
    font-weight:bold;
    color:#15803d;
    margin:12px 0
}

.rate{
    background:#eff6ff;
    color:#2563eb;
    padding:9px;
    border-radius:8px;
    font-weight:bold;
    text-align:center
}

.details{
    color:#475569;
    font-size:14px;
    line-height:1.8;
    margin-top:12px
}

.stock{
    color:#166534;
    font-weight:bold
}

.out-stock{
    color:#dc2626;
    font-weight:bold
}

.barcode-box{
    background:#f8fafc;
    text-align:center;
    padding:15px;
    border-radius:10px;
    margin-top:15px;
    overflow:hidden
}

.barcode-box svg{
    max-width:100%;
    height:auto
}

.barcode-label{
    font-weight:bold;
    color:#166534
}

/* Information button */
.info-button{
    width:45px;
    height:45px;
    border-radius:50%;
    background:#2563eb;
    color:white;
    border:none;
    font-size:23px;
    cursor:pointer;
    margin:0
}

/* Add basket button */
.add-button{
    flex:1;
    padding:13px 10px;
    border-radius:9px;
    background:#16a34a;
    color:white;
    border:none;
    font-size:15px;
    font-weight:bold;
    cursor:pointer;
    margin:0
}

.add-button:hover{
    background:#15803d
}

.add-button:disabled{
    background:#94a3b8;
    cursor:not-allowed
}

.product-actions{
    display:flex;
    gap:10px;
    align-items:center;
    margin-top:15px
}

.add-form{
    flex:1;
    margin:0
}

.search-box{
    margin:20px 0;
    position:relative
}

.search-box input{
    width:100%;
    padding:15px;
    border:2px solid #dbeafe;
    border-radius:12px;
    font-size:16px
}

.no-result{
    display:none;
    background:white;
    padding:25px;
    text-align:center;
    border-radius:12px;
    color:#64748b
}

.empty{
    background:white;
    padding:25px
}

/* Message */
.message{
    padding:15px;
    border-radius:10px;
    margin:20px 0;
    font-weight:bold
}

.success{
    background:#dcfce7;
    color:#166534;
    border:1px solid #86efac
}

.error{
    background:#fee2e2;
    color:#991b1b;
    border:1px solid #fecaca
}

.cart-link{
    display:inline-block;
    padding:12px 18px;
    background:#16a34a;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
    margin-bottom:20px
}

/* Product Information Popup */
.modal{
    display:none;
    position:fixed;
    z-index:9999;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(15,23,42,.7);
    overflow-y:auto;
    padding:20px
}

.modal-content{
    background:white;
    max-width:550px;
    width:100%;
    margin:30px auto;
    border-radius:18px;
    padding:25px
}

.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px
}

.modal-header h2{
    color:#166534
}

.close-x{
    background:#ef4444;
    color:white;
    border:none;
    width:40px;
    height:40px;
    border-radius:50%;
    font-size:22px;
    cursor:pointer
}

.modal-image{
    width:100%;
    height:280px;
    object-fit:contain;
    background:#f8fafc;
    border-radius:12px;
    margin-bottom:20px
}

.modal-details p{
    margin:13px 0;
    line-height:1.6
}

.modal-price{
    font-size:26px;
    color:#15803d;
    font-weight:bold
}

.modal-rate{
    color:#2563eb;
    font-weight:bold;
    font-size:18px
}

.modal-description{
    background:#f8fafc;
    padding:15px;
    border-radius:10px;
    color:#475569;
    line-height:1.7
}

.close-button{
    display:block;
    margin:20px auto 0;
    padding:12px 25px;
    background:#334155;
    color:white;
    border:none;
    border-radius:8px;
    cursor:pointer
}

@media(max-width:600px){

    .container{
        padding:12px
    }

    .modal-content{
        padding:18px;
        margin:15px auto
    }

    .product-actions{
        gap:8px
    }

    .add-button{
        font-size:14px;
        padding:12px 8px
    }

}

</style>
</head>

<body>

<header>
<h2>🛒 LineLess Market - Products</h2>
<p>Discover products and shop smart!</p>
</header>

<div class="container">

<a href="dashboard.php" class="back">← Dashboard</a>

<a href="cart.php" class="cart-link">🛒 View My Basket</a>

<h2>🛍️ Available Products</h2>
<p>Explore products, check prices and product details.</p>

<?php if($message != ""): ?>

<div class="message <?php echo htmlspecialchars($message_type); ?>">
    <?php echo htmlspecialchars($message); ?>
</div>

<?php endif; ?>

<div class="search-box">

<input type="text"
id="productSearch"
placeholder="🔍 Search product name or product code..."
onkeyup="searchProducts()"
autocomplete="off">

</div>

<div class="no-result" id="noResult">

<h3>😔 Product Not Found</h3>

<p>Please try another product name or code.</p>

</div>

<br>

<div class="grid" id="productGrid">

<?php if($result && $result->num_rows > 0): ?>

<?php while($row = $result->fetch_assoc()): ?>

<?php

$name = $row["product_name"];
$code = $row["product_code"];
$weight = (float)$row["weight"];
$unit = $row["weight_unit"];
$price = (float)$row["price"];
$stock = (int)$row["stock"];
$product_id = (int)$row["id"];

$perKg = pricePerKg($price,$weight,$unit);
$imageUrl = getProductImage($name);

$description = $name." is available at LineLess Market. ".
"Product weight: ".$weight.$unit.
". Price: Rs. ".number_format($price,2).
". Check availability before shopping.";

?>

<div class="card"
data-search="<?php echo htmlspecialchars(strtolower($name.' '.$code),ENT_QUOTES); ?>">

<img class="product-image"
src="<?php echo htmlspecialchars($imageUrl); ?>"
alt="<?php echo htmlspecialchars($name); ?>"
onerror="this.onerror=null;this.src='https://placehold.co/600x600?text=Image+Not+Found';"
loading="lazy">

<div class="card-content">

<h3><?php echo htmlspecialchars($name); ?></h3>

<div class="code">
Product Code: <?php echo htmlspecialchars($code); ?>
</div>

<div class="price">
₹<?php echo number_format($price,2); ?>
</div>

<div class="rate">
₹<?php echo number_format($perKg,2); ?> / kg
</div>

<div class="details">

<p>
<strong>Weight:</strong>
<?php echo htmlspecialchars($weight.$unit); ?>
</p>

<?php if($stock > 0): ?>

<p class="stock">
Available Stock: <?php echo $stock; ?>
</p>

<?php else: ?>

<p class="out-stock">
Out of Stock
</p>

<?php endif; ?>

</div>

<!-- Barcode -->
<div class="barcode-box">

<p class="barcode-label">📦 Product Barcode</p>

<svg class="product-barcode"
data-code="<?php echo htmlspecialchars($code,ENT_QUOTES); ?>"></svg>

<p><?php echo htmlspecialchars($code); ?></p>

</div>

<!-- Add to Basket + Information -->
<div class="product-actions">

<form method="POST" class="add-form">

<input type="hidden" name="product_id"
value="<?php echo $product_id; ?>">

<button type="submit"
name="add_to_basket"
class="add-button"
<?php echo $stock <= 0 ? "disabled" : ""; ?>>

<?php echo $stock <= 0 ? "Out of Stock" : "🛒 Add to Basket"; ?>

</button>

</form>

<button class="info-button"
type="button"
onclick="showInfo(this)"

data-name="<?php echo htmlspecialchars($name,ENT_QUOTES); ?>"
data-code="<?php echo htmlspecialchars($code,ENT_QUOTES); ?>"
data-weight="<?php echo htmlspecialchars($weight.$unit,ENT_QUOTES); ?>"
data-price="<?php echo htmlspecialchars(number_format($price,2),ENT_QUOTES); ?>"
data-rate="<?php echo htmlspecialchars(number_format($perKg,2),ENT_QUOTES); ?>"
data-stock="<?php echo $stock; ?>"
data-image="<?php echo htmlspecialchars($imageUrl,ENT_QUOTES); ?>"
data-description="<?php echo htmlspecialchars($description,ENT_QUOTES); ?>"

title="Product Information">ⓘ</button>

</div>

</div>
</div>

<?php endwhile; ?>

<?php else: ?>

<div class="empty">
<p>No products available.</p>
</div>

<?php endif; ?>

</div>
</div>

<!-- Product Information Popup -->

<div class="modal" id="infoModal" onclick="outsideClose(event)">

<div class="modal-content">

<div class="modal-header">

<h2>ℹ️ Product Information</h2>

<button class="close-x"
onclick="closeInfo()"
type="button">×</button>

</div>

<img id="modalImage"
class="modal-image"
src=""
alt="Product"
onerror="this.onerror=null;this.src='https://placehold.co/600x600?text=Image+Not+Found';">

<div class="modal-details">

<p>
<strong>Product Name:</strong>
<span id="modalName"></span>
</p>

<p>
<strong>Product Code:</strong>
<span id="modalCode"></span>
</p>

<p>
<strong>Product Weight:</strong>
<span id="modalWeight"></span>
</p>

<p class="modal-price">
Price: ₹<span id="modalPrice"></span>
</p>

<p class="modal-rate">
Price per kg: ₹<span id="modalRate"></span>
</p>

<p>
<strong>Available Stock:</strong>
<span id="modalStock"></span> units
</p>

<p><strong>Product Information:</strong></p>

<div class="modal-description" id="modalDescription"></div>

</div>

<button class="close-button"
onclick="closeInfo()"
type="button">Close</button>

</div>
</div>

<script>

/* Generate Code 128 Barcodes */

document.querySelectorAll(".product-barcode").forEach(function(svg){

    const code = svg.dataset.code;

    try{

        JsBarcode(svg,code,{
            format:"CODE128",
            width:2,
            height:65,
            displayValue:true,
            fontSize:14,
            margin:8,
            background:"#ffffff",
            lineColor:"#000000"
        });

    }catch(e){

        svg.outerHTML="<p>Barcode could not be generated</p>";

    }

});

/* Search Products */

function searchProducts(){

    const value = document.getElementById("productSearch")
        .value.toLowerCase().trim();

    const cards = document.querySelectorAll(".card[data-search]");
    const noResult = document.getElementById("noResult");

    let found = 0;

    cards.forEach(function(card){

        if(card.dataset.search.includes(value)){

            card.style.display="";
            found++;

        }else{

            card.style.display="none";

        }

    });

    noResult.style.display = found === 0 ? "block" : "none";

}

/* Product Information */

function showInfo(button){

    document.getElementById("modalName").textContent =
        button.dataset.name;

    document.getElementById("modalCode").textContent =
        button.dataset.code;

    document.getElementById("modalWeight").textContent =
        button.dataset.weight;

    document.getElementById("modalPrice").textContent =
        button.dataset.price;

    document.getElementById("modalRate").textContent =
        button.dataset.rate;

    document.getElementById("modalStock").textContent =
        button.dataset.stock;

    document.getElementById("modalDescription").textContent =
        button.dataset.description;

    document.getElementById("modalImage").src =
        button.dataset.image;

    document.getElementById("infoModal").style.display="block";

    document.body.style.overflow="hidden";

}

function closeInfo(){

    document.getElementById("infoModal").style.display="none";

    document.body.style.overflow="auto";

}

function outsideClose(event){

    if(event.target.id==="infoModal"){
        closeInfo();
    }

}

document.addEventListener("keydown",function(event){

    if(event.key==="Escape"){
        closeInfo();
    }

});

</script>

</body>
</html>