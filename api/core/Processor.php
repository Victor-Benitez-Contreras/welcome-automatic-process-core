<?php
require_once 'MailService.php';
require_once 'Database.php';

function ejecutarFlujoOnboarding($pathEntrada, $pathBackup, $triggerSource) {
    try {
        $pdo = Database::getInstance()->getPDO();
        
        // 1. Get Active Rules
        $rulesStmt = $pdo->query("SELECT * FROM campaign_rules WHERE active = 1");
        $rules = $rulesStmt->fetchAll(PDO::FETCH_ASSOC);

        $totalSent = 0;
        $details = [];
        $hoyStr = date('Y-m-d H:i:s');

        $pdo->beginTransaction();

        foreach ($rules as $rule) {
            $ruleId = $rule['id'];
            $ruleName = $rule['name'];
            $days = $rule['days_offset'];
            $suffix = $rule['template_suffix'];
            $segmento = $rule['segmento'] ?? 'todos';

            // 2. Select Candidates
            // Criteria: 
            // - Registered at least 'days' ago
            // - Not 'baja' (optional safety)
            // - Not already sent for this rule (check user_campaign_progress)
            // - Matches rule segment (if not 'todos')
            
            $sql = "
                SELECT u.* 
                FROM users u
                LEFT JOIN user_campaign_progress ucp ON u.id = ucp.user_id AND ucp.rule_id = :ruleId
                WHERE ucp.id IS NULL
                AND u.fecha_alta <= date('now', '-$days days')
                AND u.status != 'baja'
            ";

            $params = [':ruleId' => $ruleId];

            if ($segmento !== 'todos') {
                $sql .= " AND UPPER(u.segmento) = UPPER(:segmento)";
                $params[':segmento'] = $segmento;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $ruleSentCount = 0;

            foreach ($candidates as $user) {
                // Send Email
                $success = enviarEmailMandrill($user['email'], strtoupper($user['segmento']), $suffix);
                
                if ($success) {
                    // Record Progress
                    $ins = $pdo->prepare("INSERT INTO user_campaign_progress (user_id, rule_id, sent_at) VALUES (:uid, :rid, :now)");
                    $ins->execute([
                        ':uid' => $user['id'],
                        ':rid' => $ruleId,
                        ':now' => $hoyStr
                    ]);

                    // Update Legacy Status (for records.html compatibility)
                    // Mark as 'enviado' if not already
                    if ($user['status'] !== 'enviado') {
                        $upd = $pdo->prepare("UPDATE users SET status = 'enviado', fecha_envio_real = :now WHERE id = :id");
                        $upd->execute([':now' => $hoyStr, ':id' => $user['id']]);
                    }
                    
                    $ruleSentCount++;
                }
            }
            
            $details[$ruleName] = $ruleSentCount;
            $totalSent += $ruleSentCount;
        }

        // 3. Log Result
        registrarLog($triggerSource, $totalSent, $pdo);

        $pdo->commit();

        return [
            'enviados' => $totalSent, 
            'details' => $details,
            'status' => 'OK'
        ];

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Error en Processor: " . $e->getMessage());
        throw $e;
    }
}

function registrarLog($source, $cantidad, $pdo = null) {
    if (!$pdo) $pdo = Database::getInstance()->getPDO();
    
    $stmt = $pdo->prepare("INSERT INTO logs (trigger_source, enviados, status) VALUES (:trigger, :cant, 'Éxito')");
    $stmt->execute([
        ':trigger' => $source,
        ':cant' => $cantidad
    ]);
}