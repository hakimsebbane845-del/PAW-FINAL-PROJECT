<?php
declare(strict_types=1);
session_start();
$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_NAME') ?: 'attendance';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
];
$pdo = new PDO($dsn, $user, $pass, $options);
function json($data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json');
  echo json_encode($data);
}
function requireRole(string $role): void {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $r = $_SESSION['user']['role'] ?? '';
  if ($r !== $role) json(['error' => 'forbidden'], 403);
}
?>

