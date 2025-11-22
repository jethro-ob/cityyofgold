<?php
require __DIR__ . '/../api/db.php';
try {
    $col = $pdo->prepare("SHOW COLUMNS FROM registrations LIKE 'program_id'");
    $col->execute();
    $has = (bool)$col->fetch(PDO::FETCH_ASSOC);
    if ($has) {
        echo "program_id column already exists\n";
        exit(0);
    }
    $pdo->exec("ALTER TABLE registrations ADD COLUMN program_id INT DEFAULT NULL");
    echo "Added program_id column to registrations\n";
    // add index
    $pdo->exec("CREATE INDEX idx_reg_program_id ON registrations(program_id)");
    echo "Created index idx_reg_program_id\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
