<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
json(['user' => $_SESSION['user']]);
?>

