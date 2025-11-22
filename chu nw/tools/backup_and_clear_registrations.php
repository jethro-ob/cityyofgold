<?php
// Backup registrations to CSV and then truncate the registrations table.
// Usage: php tools/backup_and_clear_registrations.php
require __DIR__ . '/../api/db.php';
try {
    $now = date('Ymd_His');
    $backupPath = __DIR__ . "/registrations_backup_{$now}.csv";

    // Fetch all rows
    $stmt = $pdo->query('SELECT * FROM registrations');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Write CSV header + rows
    $fp = fopen($backupPath, 'w');
    if ($fp === false) {
        throw new Exception('Failed to open backup file for writing: ' . $backupPath);
    }
    if (count($rows) > 0) {
        // headers
        fputcsv($fp, array_keys($rows[0]));
        foreach ($rows as $r) {
            // convert nulls to empty string to make CSV clean
            $row = array_map(function($v){ return $v === null ? '' : $v; }, $r);
            fputcsv($fp, $row);
        }
    } else {
        // still write a header with common columns if table exists but is empty
        $colStmt = $pdo->query("SHOW COLUMNS FROM registrations");
        $cols = $colStmt->fetchAll(PDO::FETCH_ASSOC);
        $names = array_map(function($c){ return $c['Field']; }, $cols);
        if (!empty($names)) fputcsv($fp, $names);
    }
    fclose($fp);

    // Now truncate the table. Use DELETE FROM ... if TRUNCATE is not permitted.
    try {
        $pdo->exec('TRUNCATE TABLE registrations');
    } catch (Throwable $e) {
        // fallback to DELETE
        $pdo->exec('DELETE FROM registrations');
    }

    echo "Backup written to: {$backupPath}\n";
    echo "Registrations table cleared.\n";
    exit(0);
} catch (Throwable $e) {
    echo "Error during backup/clear: " . $e->getMessage() . "\n";
    exit(1);
}

?>
