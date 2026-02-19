<?php
/* Script de Backup Mensual para SQLite */
header('Content-Type: application/json');

// 1. Capa de Seguridad: Token simple
$token_seguridad = "cleanup_secret_2026"; 
$token_recibido = $_GET['token'] ?? '';

if ($token_recibido !== $token_seguridad) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Acceso denegado"]);
    exit;
}

$dbPath = '../data/database.sqlite';
$backupDir = '../data/backups';
$date = date('Y-m-d_H-i-s');
$backupFile = "database_backup_{$date}.sqlite";
$targetPath = "{$backupDir}/{$backupFile}";

// Verificaciones iniciales
if (!file_exists($dbPath)) {
    echo json_encode(["status" => "error", "message" => "Base de datos no encontrada"]);
    exit;
}

if (!is_dir($backupDir)) {
    if (!mkdir($backupDir, 0755, true)) {
        echo json_encode(["status" => "error", "message" => "No se pudo crear el directorio de backups"]);
        exit;
    }
}

// 2. Realizar copia de seguridad

// pero idealmente se usaría la API de backup online. Para este caso simple, copy() funciona. 
if (copy($dbPath, $targetPath)) {
    
    // 3. Rotación (Opcional): Mantener últimos 12 backups
    $files = glob("{$backupDir}/*.sqlite");
    if (count($files) > 12) {
        // Ordenar por fecha de modificación (más viejo primero)
        array_multisort(array_map('filemtime', $files), SORT_ASC, $files);
        // Borrar el más viejo
        unlink($files[0]);
    }

    echo json_encode([
        "status" => "success",
        "message" => "Backup creado exitosamente",
        "file" => $backupFile
    ]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Fallo al copiar el archivo de base de datos"]);
}