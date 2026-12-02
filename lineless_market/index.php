
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LineLess Market - Smart Shopping</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    background:#f8fafc;
    color:#1e293b;
}

header{
    background:white;
    padding:18px 7%;
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:15px;
    box-shadow:0 2px 10px rgba(0,0,0,0.07);
}

.logo{
    font-size:25px;
    font-weight:bold;
    color:#15803d;
}

nav a{
    text-decoration:none;
    color:#334155;
    margin-left:20px;
    font-weight:bold;
}

nav a:hover{
    color:#16a34a;
}

.hero{
    padding:75px 7%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:40px;
    flex-wrap:wrap;
    background:linear-gradient(135deg,#dcfce7,#eff6ff);
}

.hero-content{
    flex:1;
    min-width:280px;
}

.hero h1{
    font-size:48px;
    line-height:1.2;
    margin-bottom:20px;
    color:#0f172a;
}

.hero h1 span{
    color:#16a34a;
}

.hero p{
    font-size:18px;
    line-height:1.7;
    color:#475569;
    margin-bottom:25px;
}

.buttons a{
    display:inline-block;
    padding:14px 25px;
    margin:5px;
    border-radius:8px;
    text-decoration:none;
    font-weight:bold;
}

.btn-green{
    background:#16a34a;
    color:white;
}

.btn-green:hover{
    background:#166534;
}

.btn-white{
    background:white;
    color:#16a34a;
    border:2px solid #16a34a;
}

.btn-white:hover{
    background:#dcfce7;
}

.hero-visual{
    flex:1;
    min-width:280px;
    max-width:450px;
    background:white;
    padding:40px;
    border-radius:22px;
    text-align:center;
    box-shadow:0 10px 30px rgba(0,0,0,0.08);
}

.hero-visual .big-icon{
    font-size:100px;
}

.hero-visual h2{
    color:#15803d;
    margin:20px 0 12px;
}

.hero-visual p{
    font-size:16px;
    color:#64748b;
}

section{
    padding:65px 7%;
}

.section-title{
    text-align:center;
    font-size:32px;
    margin-bottom:15px;
}

.section-desc{
    text-align:center;
    color:#64748b;
    margin-bottom:40px;
}

.features{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:25px;
}

.card{
    background:white;
    padding:30px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 5px 18px rgba(0,0,0,0.05);
    transition:transform 0.3s;
}

.card:hover{
    transform:translateY(-5px);
}

.card .icon{
    font-size:45px;
    margin-bottom:15px;
}

.card h3{
    color:#15803d;
    margin-bottom:12px;
}

.card p{
    color:#64748b;
    line-height:1.6;
}

.steps-section{
    background:#ecfdf5;
}

.cta{
    text-align:center;
    background:white;
}

.cta h2{
    margin-bottom:15px;
    font-size:32px;
}

.cta p{
    color:#64748b;
    margin-bottom:25px;
}

footer{
    background:#0f172a;
    color:white;
    text-align:center;
    padding:30px 15px;
}

footer p{
    color:#cbd5e1;
    margin-top:10px;
}

@media(max-width:700px){

    header{
        justify-content:center;
        text-align:center;
    }

    nav a{
        display:inline-block;
        margin:8px;
    }

    .hero{
        padding:50px 6%;
    }

    .hero h1{
        font-size:36px;
    }

    section{
        padding:45px 6%;
    }
}
</style>
</head>

<body>

<header>

    <div class="logo">🛒 LineLess Market</div>

    <nav>
        <a href="index.php">Home</a>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </nav>

</header>

<!-- Hero Section -->

<div class="hero">

    <div class="hero-content">

        <h1>
            Shop Smarter.<br>
            <span>Scan & Go!</span>
        </h1>

        <p>
            Welcome to LineLess Market. Scan products, manage
            your shopping basket, verify weight and enjoy
            a smarter shopping experience.
        </p>

        <div class="buttons">

            <a href="login.php" class="btn-green">
                Start Shopping
            </a>

            <a href="register.php" class="btn-white">
                Create Account
            </a>

        </div>

    </div>

    <div class="hero-visual">

        <div class="big-icon">🛒📱</div>

        <h2>Smart Scan & Go</h2>

        <p>
            Scan products, add items to your basket
            and complete checkout with ease.
        </p>

    </div>

</div>

<!-- Features -->

<section>

    <h2 class="section-title">Why LineLess Market?</h2>

    <p class="section-desc">
        Smart features for a simple shopping experience.
    </p>

    <div class="features">

        <div class="card">

            <div class="icon">📱</div>

            <h3>QR Code Scanner</h3>

            <p>
                Scan product QR codes and add products
                to your shopping basket.
            </p>

        </div>

        <div class="card">

            <div class="icon">🛒</div>

            <h3>Smart Basket</h3>

            <p>
                Manage products, quantity, prices
                and your total shopping amount.
            </p>

        </div>

        <div class="card">

            <div class="icon">⚖️</div>

            <h3>Weight Verification</h3>

            <p>
                Verify your shopping basket weight
                before completing checkout.
            </p>

        </div>

        <div class="card">

            <div class="icon">🧾</div>

            <h3>Digital Bill</h3>

            <p>
                View order details, payment status
                and your shopping bill.
            </p>

        </div>

    </div>

</section>

<!-- How It Works -->

<section class="steps-section">

    <h2 class="section-title">How It Works</h2>

    <p class="section-desc">
        Shop in four simple steps.
    </p>

    <div class="features">

        <div class="card">

            <div class="icon">1️⃣</div>

            <h3>Scan Product</h3>

            <p>
                Scan the product QR code
                using the scanner.
            </p>

        </div>

        <div class="card">

            <div class="icon">2️⃣</div>

            <h3>Add to Basket</h3>

            <p>
                Add products to your basket
                and manage quantities.
            </p>

        </div>

        <div class="card">

            <div class="icon">3️⃣</div>

            <h3>Verify Weight</h3>

            <p>
                Complete basket weight verification
                before checkout.
            </p>

        </div>

        <div class="card">

            <div class="icon">4️⃣</div>

            <h3>Checkout</h3>

            <p>
                Choose your payment method
                and complete your order.
            </p>

        </div>

    </div>

</section>

<!-- Call to Action -->

<section class="cta">

    <h2>Start Smart Shopping Today!</h2>

    <p>
        Join LineLess Market and experience
        a smarter way to shop.
    </p>

    <div class="buttons">

        <a href="login.php" class="btn-green">
            Login Now
        </a>

        <a href="register.php" class="btn-white">
            Register Now
        </a>

    </div>

</section>

<!-- Footer -->

<footer>

    <h3>🛒 LineLess Market</h3>

    <p>Smart Scan & Go Shopping System</p>

    <p>© 2026 LineLess Market | All Rights Reserved</p>

</footer>

</body>
</html>
