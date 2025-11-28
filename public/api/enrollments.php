<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : null;
  if ($groupId) {
    $stmt = $pdo->prepare('SELECT e.id, e.student_id, e.group_id, u.uid, u.name, u.email FROM enrollments e JOIN users u ON u.id = e.student_id WHERE e.group_id = ?');
    $stmt->execute([$groupId]);
    json(['enrollments' => $stmt->fetchAll()]);
  } else {
    $stmt = $pdo->query('SELECT e.id, e.student_id, e.group_id FROM enrollments e');
    json(['enrollments' => $stmt->fetchAll()]);
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $student_id = (int)($input['student_id'] ?? 0);
  $group_id = (int)($input['group_id'] ?? 0);
  if (!$student_id || !$group_id) json(['error' => 'missing_fields'], 400);
  $stmt = $pdo->prepare('INSERT INTO enrollments (student_id, group_id) VALUES (?,?)');
  $stmt->execute([$student_id, $group_id]);
  json(['id' => (int)$pdo->lastInsertId()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$id) json(['error' => 'missing_id'], 400);
  $stmt = $pdo->prepare('DELETE FROM enrollments WHERE id = ?');
  $stmt->execute([$id]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

