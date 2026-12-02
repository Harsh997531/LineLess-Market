
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit();
}

require_once "../config/db.php";

$result = $conn->query(
    "SELECT activity_logs.*, users.name
     FROM activity_logs
     LEFT JOIN users ON activity_logs.user_id = users.id
     ORDER BY activity_logs.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activity Monitoring</title>

<style>
*{
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    background:#f1f5f9;
    margin:0;
    padding:20px;
}

.container{
    max-width:1100px;
    margin:auto;
}

.box{
    background:white;
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 10px #ddd;
    margin-top:20px;
}

h2{
    color:#166534;
    margin-bottom:20px;
}

.back{
    display:inline-block;
    background:#166534;
    color:white;
    padding:10px 15px;
    border-radius:7px;
    text-decoration:none;
}

.tablebox{
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:700px;
}

th,td{
    border:1px solid #ddd;
    padding:12px;
    text-align:left;
}

th{
    background:#166534;
    color:white;
}

tr:nth-child(even){
    background:#f9fafb;
}
</style>
</head>

<body>

<div class="container">

<a class="back" href="dashboard.php">← Admin Dashboard</a>

<div class="box">

<h2>📊 System Activity Monitoring</h2>

<div class="tablebox">

<table>

<thead>
<tr>
<th>ID</th>
<th>User</th>
<th>Role</th>
<th>Activity</th>
<th>Details</th>
<th>Date</th>
</tr>
</thead>

<tbody>

<?php if($result && $result->num_rows > 0) { ?>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
<td><?php echo $row["id"]; ?></td>

<td>
<?php echo htmlspecialchars($row["name"] ?? "Deleted User"); ?>
</td>

<td>
<?php echo htmlspecialchars($row["user_role"]); ?>
</td>

<td>
<?php echo htmlspecialchars($row["activity"]); ?>
</td>

<td>
<?php echo htmlspecialchars($row["details"] ?? ""); ?>
</td>

<td>
<?php echo htmlspecialchars($row["created_at"]); ?>
</td>
</tr>

<?php } ?>

<?php } else { ?>

<tr>
<td colspan="6">No activity recorded yet.</td>
</tr>

<?php } ?>

</tbody>

</table>

</div>
</div>
</div>

</body>
</html>
