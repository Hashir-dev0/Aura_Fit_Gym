<?php
/**
 * ============================================================
 * PRODUCTION DEPLOYMENT WARNING
 * ============================================================
 * This file performs one-time database initialization.
 *
 * - Do NOT leave this file publicly accessible in production.
 * - Delete, restrict, or move it behind authentication after
 *   successful setup.
 * - Leaving it exposed allows anyone to reset or corrupt the DB.
 * ============================================================
 *
 * One-time setup: creates database tables if MySQL is running.
 * Visit: http://localhost:8000/setup.php
 * Delete this file after successful setup in production.
 */
declare(strict_types=1);

// ── Prevent re-execution: check for installed.lock ──
$lockFile = __DIR__ . '/installed.lock';
if (file_exists($lockFile)) {
    http_response_code(403);
    $lockTime = @file_get_contents($lockFile);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>AuraFit Setup — Already Installed</title><link rel="icon" type="image/png" href="assets/images/favicon.png"><link rel="stylesheet" href="assets/css/styles.css"><style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;}.setup{max-width:520px;background:#111;border:1px solid rgba(185,28,44,0.3);padding:40px;border-radius:8px;}.setup h1{font-family:"Bebas Neue",sans-serif;color:#b91c2c;margin-bottom:24px;}.setup p{margin:12px 0;padding:12px;border-radius:4px;font-size:0.9rem;}.setup .error{background:rgba(185,28,44,0.15);border:1px solid #b91c2c;}.setup .info{background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.15);}.setup a{color:#b91c2c;margin-top:20px;display:inline-block;}</style></head><body><div class="setup"><h1>AURAFIT SETUP</h1><p class="error">⛔ Setup has already been completed.</p><p class="info">The database was initialized on: <strong>' . htmlspecialchars($lockTime ?: 'Unknown', ENT_QUOTES, 'UTF-8') . '</strong></p><p class="info">To re-run setup, delete the <code>installed.lock</code> file from the project root.</p><a href="index.php">→ Open Website</a></div></body></html>';
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbName = 'aurafit_gym';

$messages = [];

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $sql = file_get_contents(__DIR__ . '/database/schema.sql');
    if ($sql === false) {
        throw new RuntimeException('Could not read database/schema.sql');
    }

    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/seed-dummy-users.php';
    $seeded = seedDummyUsers($pdo);
    if ($seeded > 0) {
        $messages[] = ['success', "Seeded {$seeded} demo athletes (@aurafit.demo — password: AuraFit123!)"];
    }

    // ── Create installed.lock to prevent future re-execution ──
    file_put_contents($lockFile, date('Y-m-d H:i:s T'));

    $messages[] = ['success', 'Database aurafit_gym created and seeded successfully!'];
    $messages[] = ['success', 'Go to index.php and register a member account.'];
} catch (PDOException $e) {
    $messages[] = ['error', 'Setup failed: ' . $e->getMessage()];
    $messages[] = ['error', 'Make sure MySQL is running (XAMPP/WAMP) and root credentials match config/database.php'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AuraFit Setup</title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="stylesheet" href="assets/css/styles.css">
  <style>
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:24px; }
    .setup { max-width:520px; background:#111; border:1px solid rgba(185,28,44,0.3); padding:40px; border-radius:8px; }
    .setup h1 { font-family:'Bebas Neue',sans-serif; color:#b91c2c; margin-bottom:24px; }
    .setup p { margin:12px 0; padding:12px; border-radius:4px; font-size:0.9rem; }
    .setup .success { background:rgba(0,200,83,0.15); border:1px solid #00c853; }
    .setup .error { background:rgba(185,28,44,0.15); border:1px solid #b91c2c; }
    .setup a { color:#b91c2c; margin-top:20px; display:inline-block; }
  </style>
</head>
<body>
  <div class="setup">
    <h1>AURAFIT SETUP</h1>
    <?php foreach ($messages as [$type, $msg]): ?>
    <p class="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($msg) ?></p>
    <?php endforeach; ?>
    <a href="index.php">→ Open Website</a>
  </div>
</body>
</html>
