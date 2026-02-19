<?php
require_once '../core/CsvImporter.php';

// Simple Token Check (Match with Trigger Token for consistency)
$TOKEN = 'onboarding_secret_2026';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Check Token
$inputToken = $_POST['token'] ?? '';
if ($inputToken !== $TOKEN) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid Token']);
    exit;
}

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No valid file uploaded']);
    exit;
}

try {
    $importer = new CsvImporter();
    $count = $importer->import($_FILES['csv_file']['tmp_name']);
    
    echo json_encode(['success' => true, 'message' => "Imported $count users successfully."]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
