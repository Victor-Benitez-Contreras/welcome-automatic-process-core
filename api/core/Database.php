<?php

class Database {
    private static $instance = null;
    private $pdo;
    private $dbPath;

    private function __construct() {
        $this->dbPath = __DIR__ . '/../data/database.sqlite';
        $this->init();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getPDO() {
        return $this->pdo;
    }

    private function init() {
        // Ensure data directory exists
        $dir = dirname($this->dbPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        try {
            $this->pdo = new PDO('sqlite:' . $this->dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create Users Table
            // Statuses: 'en espera', 'enviado'
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT UNIQUE,
                nombre TEXT,
                id_instalacion TEXT,
                fecha_alta DATE,
                segmento TEXT,
                status TEXT DEFAULT 'en espera',
                fecha_envio_real DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

            // Migration: Add id_instalacion if it doesn't exist (for existing databases)
            $res = $this->pdo->query("PRAGMA table_info(users)");
            $columns = $res->fetchAll(PDO::FETCH_ASSOC);
            $hasIdInstalacion = false;
            foreach ($columns as $col) {
                if ($col['name'] === 'id_instalacion') {
                    $hasIdInstalacion = true;
                    break;
                }
            }
            if (!$hasIdInstalacion) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN id_instalacion TEXT");
            }

            // Create Logs Table
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
                trigger_source TEXT,
                enviados INTEGER,
                status TEXT
            )");

            // [NEW] Campaign Rules Table
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS campaign_rules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                days_offset INTEGER NOT NULL,
                active INTEGER DEFAULT 1,
                template_suffix TEXT,
                segmento TEXT DEFAULT 'todos'
            )");

            // Migration: Add segmento to campaign_rules if it doesn't exist (for existing databases)
            $resCR = $this->pdo->query("PRAGMA table_info(campaign_rules)");
            $colsCR = $resCR->fetchAll(PDO::FETCH_ASSOC);
            $hasSegmento = false;
            foreach ($colsCR as $col) {
                if ($col['name'] === 'segmento') {
                    $hasSegmento = true;
                    break;
                }
            }
            if (!$hasSegmento) {
                $this->pdo->exec("ALTER TABLE campaign_rules ADD COLUMN segmento TEXT DEFAULT 'todos'");
            }

            // [NEW] User Progress Table
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS user_campaign_progress (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                rule_id INTEGER,
                sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(user_id) REFERENCES users(id),
                FOREIGN KEY(rule_id) REFERENCES campaign_rules(id)
            )");

            // [NEW] Seed Default Rule (Day 9) if not exists
            $cnt = $this->pdo->query("SELECT COUNT(*) FROM campaign_rules")->fetchColumn();
            if ($cnt == 0) {
                $this->pdo->exec("INSERT INTO campaign_rules (name, days_offset, active, template_suffix, segmento) VALUES ('Bienvenida Día 9', 9, 1, '', 'todos')");
            }

        } catch (PDOException $e) {
            die("DB Connection Error: " . $e->getMessage());
        }
    }
}
