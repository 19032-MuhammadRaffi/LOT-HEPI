<?php
header('Content-Type: application/json');
require '../conn.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO production_plan (model, plan_date, shift1, shift2, shift3)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE 
        shift1 = VALUES(shift1), 
        shift2 = VALUES(shift2), 
        shift3 = VALUES(shift3)
");

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => $conn->error]);
    exit;
}

foreach ($data as $key => $value) {
    $parts = explode('_', $key);
    if (count($parts) < 3) continue;

    $shift = (int)array_pop($parts);
    $day = (int)array_pop($parts);
    $model = implode('_', $parts);

    $year = date("Y");
    $month = date("n"); // tanpa leading zero
    $dateObj = DateTime::createFromFormat('Y-n-j', "$year-$month-$day");
    if (!$dateObj) continue;

    $plan_date = $dateObj->format("Y-m-d");

    $shift1 = isset($data["{$model}_{$day}_1"]) ? (int)$data["{$model}_{$day}_1"] : 0;
    $shift2 = isset($data["{$model}_{$day}_2"]) ? (int)$data["{$model}_{$day}_2"] : 0;
    $shift3 = isset($data["{$model}_{$day}_3"]) ? (int)$data["{$model}_{$day}_3"] : 0;

    $stmt->bind_param("ssiii", $model, $plan_date, $shift1, $shift2, $shift3);
    $stmt->execute();
}

echo json_encode(['success' => true]);
