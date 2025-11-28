<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
try {
  $pdo->query('SELECT 1');
  json(['ok' => true, 'db' => 'connected']);
} catch (Throwable $e) {
  json(['ok' => false, 'error' => 'db_connection_failed'], 500);
}
?>

