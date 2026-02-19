<?php
require_once 'Database.php';

class CsvImporter {
    
    public function import($filePath) {
        if (!file_exists($filePath)) {
            throw new Exception("File not found.");
        }

        $pdo = Database::getInstance()->getPDO();
        $handle = fopen($filePath, "r");
        
        if ($handle === false) {
            throw new Exception("Could not open file.");
        }

        $header = fgetcsv($handle); // Assume first row is header
        // Normalize headers to lowercase to avoid case issues
        $header = array_map('strtolower', $header);
        
        // Expected columns: email, fecha_alta, segmento... rest are optional
        
        $pdo->beginTransaction();
        
        try {
            $count = 0;
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < count($header)) continue; // Skip incomplete lines
                
                $row = array_combine($header, $data);
                
                // Extract key fields
                $email = $row['email'] ?? null;
                $nombre = $row['nombre'] ?? '';
                $id_instalacion = $row['id_instalacion'] ?? $row['id_instalación'] ?? '';
                $fecha_alta = $row['fecha_alta'] ?? null;
                $segmento = $row['segmento'] ?? '';
                $status = $row['status'] ?? 'en espera';

                if ($email && $fecha_alta) {
                    // Normalize date format if needed, assuming Y-m-d or conformant
                    $stmt = $pdo->prepare("INSERT OR REPLACE INTO users (email, nombre, id_instalacion, fecha_alta, segmento, status) VALUES (:email, :nombre, :id_instalacion, :fecha_alta, :segmento, :status)");
                    $stmt->execute([
                        ':email' => $email,
                        ':nombre' => $nombre,
                        ':id_instalacion' => $id_instalacion,
                        ':fecha_alta' => $fecha_alta,
                        ':segmento' => $segmento,
                        ':status' => $status
                    ]);
                    $count++;
                }
            }
            
            $pdo->commit();
            fclose($handle);
            return $count;

        } catch (Exception $e) {
            $pdo->rollBack();
            fclose($handle);
            throw $e;
        }
    }
}
