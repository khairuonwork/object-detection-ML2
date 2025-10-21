<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'koneksi.php';
$rawData = file_get_contents('php://input');
if (!$rawData !==false && strlen(trim($rawData)) > 0) {
    file_put_contents("debug_input.txt", 
    "====" . date("Y-m-d H:i:s") . "====\n" . $rawData . "\n", FILE_APPEND);
}
if($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal ' . $conn->connect_error], JSON_PRETTY_PRINT);
    exit();
}
$data = json_decode($rawData, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['status' => 'error', 'message' => 'Data JSON tidak valid' . json_last_error_msg], JSON_PRETTY_PRINT);
    exit();
}
if (!isset($data['detections']) || !is_array($data['detections'])){
    echo json_encode(['status' => 'error', 'message' => 'Data deteksi tidak ditemukan atau tidak valid'], JSON_PRETTY_PRINT);
    exit();
}

$inserted = 0;
$errors = [];
$stmt = $conn->prepare("INSERT INTO detections (class_name, confidence, timestamp) VALUES (?, ?, ?)");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan pernyataan: ' . $conn->error], JSON_PRETTY_PRINT);
    exit();
}

foreach ($data["detections"] as $det) {
    if (!isset($det['class_name'], $det['confidence'], $det['timestamp'])) {
        $errors[] = "Data deteksi tidak lengkap: " . json_encode($det);
        continue;
    }
    $class_name = $det['class_name'];
    $confidence = floatval($det['confidence']);
    $timestamp = $det['timestamp'];
    $stmt->bind_param("sds", $class_name, $confidence, $timestamp);
    if ($stmt->execute()) {
        $inserted++;
    } else {
        $errors[] = "Gagal memasukkan data: " . $stmt->error;
    }
}

$stmt->close();
$conn->close();
$response = [
    'status' => 'success' > 0 ? "success" : "warning",
    'inserted' => $inserted,
    'errors' => $errors
];
echo json_encode($response, JSON_PRETTY_PRINT);
?>
