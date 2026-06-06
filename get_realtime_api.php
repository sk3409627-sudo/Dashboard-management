<?php
header('Content-Type: application/json');
include 'db_connect.php';

$result = mysqli_query($conn, "SELECT total_sales, total_orders, total_visitors, total_employees FROM realtime_data LIMIT 1");
$data = mysqli_fetch_assoc($result);
echo json_encode($data);
?>