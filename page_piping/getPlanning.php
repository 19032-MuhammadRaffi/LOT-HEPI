<?php
header('Content-Type: application/json');
require '../conn.php';

// Ambil tanggal hari ini dan 5 hari ke depan
$dateToday = date("Y-m-d");
$dateFuture = date("Y-m-d", strtotime("+3 days"));

// Siapkan dan eksekusi query
$query = "SELECT model, plan_date, shift1, shift2, shift3 
          FROM production_plan 
          WHERE plan_date BETWEEN ? AND ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $dateToday, $dateFuture);
$stmt->execute();
$result = $stmt->get_result();

// Susun data ke format JSON yang diinginkan
$data = [];
while ($row = $result->fetch_assoc()) {
    $model = trim($row['model']);
    $day = (int)date("j", strtotime($row['plan_date']));
    $data["{$model}_{$day}_1"] = (int)$row['shift1'];
    $data["{$model}_{$day}_2"] = (int)$row['shift2'];
    $data["{$model}_{$day}_3"] = (int)$row['shift3'];
}

echo json_encode($data);
