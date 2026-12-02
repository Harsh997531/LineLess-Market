
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$message = "";
$uploadDir = "../uploads/payment_qr/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$result = $conn->query("SELECT * FROM payment_settings WHERE id = 1");
$settings = $result ? $result->fetch_assoc() : null;

if (!$settings) {
    $conn->query("INSERT IGNORE INTO payment_settings (id) VALUES (1)");
    $result = $conn->query("SELECT * FROM payment_settings WHERE id = 1");
    $settings = $result->fetch_assoc();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $upi_id = trim($_POST["upi_id"] ?? "");
    $upi_name = trim($_POST["upi_name"] ?? "");
    $qr_image = $settings["qr_image"] ?? null;

    if (!empty($_FILES["qr_file"]["name"])) {

        if ($_FILES["qr_file"]["error"] !== UPLOAD_ERR_OK) {
            $message = "QR image upload failed.";
        } else {

            $allowedTypes = ["image/jpeg", "image/png", "image/webp"];
            $fileType = mime_content_type($_FILES["qr_file"]["tmp_name"]);

            if (!in_array($fileType, $allowedTypes)) {
                $message = "Only JPG, PNG or WEBP images are allowed.";
            } elseif ($_FILES["qr_file"]["size"] > 5 * 1024 * 1024) {
                $message = "Image size must be less than 5 MB.";
            } else {

                $extension = match ($fileType) {
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp",
                    default => ""
                };

                $newFile = "qr_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $extension;
                $target = $uploadDir . $newFile;

                if (move_uploaded_file($_FILES["qr_file"]["tmp_name"], $target)) {

                    $qr_image = "uploads/payment_qr/" . $newFile;

                    if (!empty($settings["qr_image"])) {
                        $oldFile = "../" . $settings["qr_image"];
                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                } else {
                    $message = "Unable to save QR image.";
                }
            }
        }
    }

    if ($message == "") {

        $stmt = $conn->prepare(
            "UPDATE payment_settings
             SET qr_image = ?, upi_id = ?, upi_name = ?
             WHERE id = 1"
        );

        $stmt->bind_param("sss", $qr_image, $upi_id, $upi_name);

        if ($stmt->execute()) {
            $message = "Payment settings saved successfully!";
        } else {
            $message = "Database update failed.";
        }

        $stmt->close();
    }

    $result = $conn->query("SELECT * FROM payment_settings WHERE id = 1");
    $settings = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>UPI Payment Settings</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f5f9;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 650px;
    margin: 30px auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.08);
}

h2 {
    color: #222;
    text-align: center;
}

label {
    display: block;
    margin-top: 18px;
    font-weight: bold;
}

input[type="text"],
input[type="file"] {
    width: 100%;
    padding: 12px;
    margin-top: 8px;
    border: 1px solid #ccc;
    border-radius: 7px;
}

button {
    background: #198754;
    color: white;
    border: none;
    padding: 13px;
    margin-top: 22px;
    width: 100%;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
}

button:hover {
    background: #146c43;
}

.message {
    background: #e7f7ed;
    color: #167443;
    padding: 12px;
    border-radius: 8px;
    margin-top: 15px;
}

.qr {
    display: block;
    max-width: 260px;
    width: 100%;
    margin: 20px auto;
    border: 1px solid #ddd;
    border-radius: 10px;
    padding: 10px;
}

.back {
    display: inline-block;
    text-decoration: none;
    color: #2563eb;
    margin-bottom: 15px;
}
</style>
</head>

<body>

<div class="container">

<a class="back" href="dashboard.php">← Admin Dashboard</a>

<h2>💳 UPI Payment Settings</h2>

<?php if ($message != ""): ?>
<div class="message">
    <?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<label>UPI ID</label>
<input type="text"
       name="upi_id"
       placeholder="example@upi"
       value="<?= htmlspecialchars($settings["upi_id"] ?? "") ?>">

<label>UPI Account Name</label>
<input type="text"
       name="upi_name"
       placeholder="Account Holder Name"
       value="<?= htmlspecialchars($settings["upi_name"] ?? "") ?>">

<label>Upload Admin UPI QR Code</label>
<input type="file"
       name="qr_file"
       accept="image/jpeg,image/png,image/webp">

<p style="color:#666;font-size:13px;">
JPG, PNG, WEBP | Maximum 5 MB
</p>

<?php if (!empty($settings["qr_image"])): ?>
<h3 style="text-align:center;">Current QR Code</h3>

<img class="qr"
     src="../<?= htmlspecialchars($settings["qr_image"]) ?>"
     alt="Admin UPI QR Code">
<?php endif; ?>

<button type="submit">Save Payment Settings</button>

</form>

</div>

</body>
</html>
