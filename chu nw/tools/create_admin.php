<?php
// CLI helper to create or reset an admin user for the app.
// Usage: php create_admin.php username password
// If run without args, prompts interactively.

if (php_sapi_name() !== 'cli') {
    echo "This script must be run from the command line.\n";
    exit(1);
}

require __DIR__ . '/../api/db.php';

$options = getopt('', ['username::', 'password::']);
$username = $argv[1] ?? null;
$password = $argv[2] ?? null;

if (!$username) {
    fwrite(STDOUT, "Enter admin username: ");
    $username = trim(fgets(STDIN));
}
if (!$password) {
    fwrite(STDOUT, "Enter password (will be hashed): ");
    if (preg_match('/^win/i', PHP_OS)) {
        // Windows: no silent prompt, read plainly
        $password = trim(fgets(STDIN));
    } else {
        // Try to hide input on *nix
        system('stty -echo');
        $password = trim(fgets(STDIN));
        system('stty echo');
        fwrite(STDOUT, "\n");
    }
}

if (!$username || !$password) {
    echo "Username and password are required.\n";
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Check if user exists
    $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if ($row) {
        $u = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
        $u->execute([$hash, $row['id']]);
        echo "Updated password for user '{$username}' (id={$row['id']}).\n";
    } else {
        $i = $pdo->prepare('INSERT INTO admins (username, password) VALUES (?, ?)');
        $i->execute([$username, $hash]);
        echo "Created admin user '{$username}'.\n";
    }
} catch (PDOException $e) {
    echo "DB error: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
