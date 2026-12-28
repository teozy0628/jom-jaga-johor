<?php
declare(strict_types=1);

$jsonPath = '/var/www/html/docker/sync_snapshot.json';
if (!file_exists($jsonPath)) {
    exit(0);
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: 'railway';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';

$pdo = new PDO("mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Copy evidence files onto the mounted volume if missing
$seedEv = '/var/www/html/docker/seed_evidence';
$dstEv  = '/var/www/html/storage/app/public/evidence';
if (is_dir($seedEv)) {
    @mkdir($dstEv, 0775, true);
    foreach (glob($seedEv . '/*') ?: [] as $f) {
        if (is_file($f)) {
            $target = $dstEv . '/' . basename($f);
            if (!file_exists($target)) {
                copy($f, $target);
            }
        }
    }
}

$currentCount = (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
if ($currentCount >= 10) {
    echo "Cloud DB already has {$currentCount} complaints; skipping snapshot import.\n";
    exit(0);
}

$data = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
$order = [
    'districts',
    'authorities',
    'complaint_categories',
    'tourist_attractions',
    'users',
    'complaints',
    'complaint_evidence',
    'complaint_status_histories',
    'notifications',
    'push_tokens',
];

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
try {
    foreach (array_reverse($order) as $table) {
        $pdo->exec("TRUNCATE TABLE `{$table}`");
    }

    foreach ($order as $table) {
        $rows = $data[$table] ?? [];
        if (empty($rows)) {
            continue;
        }
        $cols = array_keys($rows[0]);
        $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $phSql  = implode(', ', array_fill(0, count($cols), '?'));
        $stmt   = $pdo->prepare("INSERT INTO `{$table}` ({$colSql}) VALUES ({$phSql})");
        foreach ($rows as $row) {
            $stmt->execute(array_values($row));
        }
        echo "Imported {$table}: " . count($rows) . " rows\n";
    }
} finally {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

echo "Cloud snapshot sync completed!\n";
