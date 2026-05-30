<?php
declare(strict_types=1);

function statusRow(string $label, bool $ok, string $detail): void
{
    $class = $ok ? 'ok' : 'bad';
    $state = $ok ? 'OK' : 'Check';
    echo "<tr><th>" . htmlspecialchars($label) . "</th><td class=\"$class\">$state</td><td>" . htmlspecialchars($detail) . "</td></tr>";
}

$configPath = __DIR__ . '/config.php';
$config = is_file($configPath) ? require $configPath : null;
$dbConfig = is_array($config) ? ($config['database'] ?? []) : [];
$dbConnected = false;
$dbMessage = 'Not tested.';

if (is_array($dbConfig) && ($dbConfig['driver'] ?? '') === 'mysql') {
    try {
        $host = $dbConfig['host'] ?? '';
        $database = $dbConfig['database'] ?? '';
        $charset = $dbConfig['charset'] ?? 'utf8mb4';
        $port = $dbConfig['port'] ?? null;
        $portSegment = $port ? ';port=' . $port : '';
        $dsn = "mysql:host={$host}{$portSegment};dbname={$database};charset={$charset}";
        $pdo = new PDO($dsn, $dbConfig['username'] ?? '', $dbConfig['password'] ?? '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dbConnected = true;
        $dbMessage = 'Connected to MySQL successfully.';
    } catch (Throwable $error) {
        $dbMessage = $error->getMessage();
    }
} elseif ($config === null) {
    $dbMessage = 'config.php was not found in this folder.';
} else {
    $dbMessage = 'config.php exists, but database.driver is not set to mysql.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Haven Deployment Check</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 32px; color: #222; background: #f6f6f6; }
    main { max-width: 900px; margin: auto; background: white; padding: 24px; border: 1px solid #ddd; border-radius: 8px; }
    table { width: 100%; border-collapse: collapse; margin-top: 18px; }
    th, td { border: 1px solid #ddd; padding: 10px; text-align: left; vertical-align: top; }
    th { width: 180px; background: #f0f0f0; }
    .ok { color: #146b33; font-weight: bold; }
    .bad { color: #9b2f22; font-weight: bold; }
    code { background: #eee; padding: 2px 5px; border-radius: 4px; }
  </style>
</head>
<body>
  <main>
    <h1>Book Haven Deployment Check</h1>
    <p>Upload this file to <code>htdocs</code>, then open <code>/deploy_check.php</code> on your InfinityFree site.</p>
    <table>
      <tbody>
        <?php statusRow('PHP Version', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION); ?>
        <?php statusRow('Current Folder', basename(__DIR__) === 'htdocs', __DIR__); ?>
        <?php statusRow('index.php', is_file(__DIR__ . '/index.php'), is_file(__DIR__ . '/index.php') ? 'Found.' : 'Missing from this folder.'); ?>
        <?php statusRow('includes/bootstrap.php', is_file(__DIR__ . '/includes/bootstrap.php'), is_file(__DIR__ . '/includes/bootstrap.php') ? 'Found.' : 'Missing includes folder or bootstrap file.'); ?>
        <?php statusRow('config.php', is_file($configPath), is_file($configPath) ? 'Found.' : 'Missing. Copy config.example.php to config.php and add InfinityFree MySQL credentials.'); ?>
        <?php statusRow('PDO MySQL Extension', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'pdo_mysql is enabled.' : 'pdo_mysql is not enabled.'); ?>
        <?php statusRow('MySQL Connection', $dbConnected, $dbMessage); ?>
      </tbody>
    </table>
  </main>
</body>
</html>
