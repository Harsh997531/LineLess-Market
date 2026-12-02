
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "seller") {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seller Dashboard - LineLess Market</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    background:#f1f5f9;
}

header{
    background:#1e40af;
    color:white;
    padding:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:10px;
}

header a{
    background:white;
    color:#1e40af;
    padding:10px 15px;
    text-decoration:none;
    border-radius:7px;
    font-weight:bold;
}

.container{
    max-width:1100px;
    margin:30px auto;
    padding:20px;
}

.welcome{
    background:white;
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
    margin-bottom:25px;
}

.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
    gap:20px;
}

.card{
    background:white;
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
}

.card h3{
    color:#1e40af;
    margin-bottom:15px;
}

.card p{
    margin-bottom:20px;
    line-height:1.5;
}

.card a{
    display:inline-block;
    background:#2563eb;
    color:white;
    padding:11px 16px;
    border-radius:7px;
    text-decoration:none;
}

.card a:hover{
    background:#1d4ed8;
}

footer{
    text-align:center;
    padding:20px;
}
</style>
</head>

<body>

<header>

<h2>🛒 LineLess Market - Seller</h2>

<a href="../logout.php">Logout</a>

</header>

<div class="container">

<div class="welcome">

<h2>
Welcome,
<?php echo htmlspecialchars($_SESSION["user_name"]); ?>!
</h2>

<p>Seller Dashboard - Smart Shopping Management</p>

</div>

<div class="grid">

<div class="card">
<h3>📦 Customer Orders</h3>
<p>View customer shopping orders and basket items.</p>
<a href="orders.php">View Orders</a>
</div>

<div class="card">
<h3>🔎 Scan / Add Product</h3>
<p>Scan products that customers forgot to scan and add them to their order.</p>
<a href="scan.php">Scan Product</a>
</div>

<div class="card">
<h3>💰 Cash Payment</h3>
<p>Check pending cash payments and confirm cash received.</p>
<a href="payments.php">Manage Payments</a>
</div>

<div class="card">
<h3>🧾 Bills</h3>
<p>View customer bills and print receipts.</p>
<a href="bills.php">View Bills</a>
</div>

<div class="card">
<h3>⚖️ Weight Verification</h3>
<p>Check customer basket weight before checkout to help verify scanned products.</p>
<a href="../customer/weight_check.php">Weight Check Demo</a>
</div>

</div>

</div>

<footer>

<p>LineLess Market | Seller Panel</p>

</footer>

</body>
</html>
