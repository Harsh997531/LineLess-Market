# LineLess Market – Smart Scan & Go Shopping System

A PHP and MySQL web application prototype for smart shopping.

## Technologies
- PHP
- MySQL / MariaDB
- HTML, CSS, JavaScript
- XAMPP

## Project modules
- Admin
- Seller
- Customer

## Features in this submitted project
- Product and user management
- Barcode scanning
- Shopping cart and checkout flow
- Order management
- Demo payment / UPI claim workflow
- Basket weight-check prototype

## Setup (local XAMPP)
1. Install and start Apache and MySQL in XAMPP.
2. Create a database named `lineless_market` in phpMyAdmin.
3. Import `lineless_market_structure.sql`.
4. Copy `config/db.example.php` to `config/db.php`.
5. Edit `config/db.php` with your local MySQL username/password.
6. Copy this project folder into `C:\\xampp\\htdocs\\`.
7. Open `http://localhost/lineless_market/`.

## Important
- This repository package omits the local database configuration, default account-creation script, and payment QR upload.
- The SQL file contains table structure only, not the original sample records.
- Existing local demo data and account credentials remain in your original XAMPP project.
- Payment and weight features are a prototype/demo; do not describe them as verified real payment or completed physical sensor integration.
- Android app and physical ESP32/HX711/load-cell integration are planned, not included as completed features.

## Resume project entry
**LineLess Market – Smart Scan & Go Shopping System**  
Technologies: PHP, MySQL, HTML, CSS, JavaScript, XAMPP  
Developed a role-based shopping web application with product management, barcode scanning, cart, checkout, order management, and prototype basket weight verification. Demo payment workflow included.
