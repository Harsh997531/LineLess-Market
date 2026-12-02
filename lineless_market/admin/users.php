
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$customers = $conn->query("
    SELECT id, name, email, phone, created_at
    FROM users
    WHERE role = 'customer'
    ORDER BY id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customers - LineLess Market</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

h2 {
    text-align: center;
    color: #1e40af;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 10px #ddd;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    border: 1px solid #ddd;
    padding: 12px;
    text-align: left;
}

th {
    background: #1e40af;
    color: white;
}

tr:nth-child(even) {
    background: #f8fafc;
}

a {
    display: inline-block;
    background: #2563eb;
    color: white;
    padding: 10px 15px;
    border-radius: 7px;
    text-decoration: none;
    margin-top: 15px;
}

a:hover {
    background: #1d4ed8;
}
</style>
</head>

<body>

<div class="container">

<h2>👥 Customer Management</h2>

<div class="card">

<?php if ($customers && $customers->num_rows > 0): ?>

<table>

<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>Registration Date</th>
</tr>
</thead>

<tbody>

<?php while ($customer = $customers->fetch_assoc()): ?>

<tr>
<td><?php echo (int)$customer['id']; ?></td>

<td><?php echo htmlspecialchars($customer['name']); ?></td>

<td><?php echo htmlspecialchars($customer['email']); ?></td>

<td><?php echo htmlspecialchars($customer['phone']); ?></td>

<td><?php echo htmlspecialchars($customer['created_at']); ?></td>
</tr>

<?php endwhile; ?>

</tbody>
</table>

<?php else: ?>

<p>No customers registered yet.</p>

<?php endif; ?>

</div>

<a href="dashboard.php">← Admin Dashboard</a>

</div>

</body>
</html>
