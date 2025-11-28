<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;
  $teacherId = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : null;
  if ($courseId) {
    $stmt = $pdo->prepare('SELECT g.id, g.name, g.course_id, g.capacity FROM groups g WHERE g.course_id = ?');
    $stmt->execute([$courseId]);
    json(['groups' => $stmt->fetchAll()]);
  } elseif ($teacherId) {
    $stmt = $pdo->prepare('SELECT g.id, g.name, g.course_id, g.capacity FROM groups g JOIN courses c ON c.id = g.course_id WHERE c.teacher_id = ?');
    $stmt->execute([$teacherId]);
    json(['groups' => $stmt->fetchAll()]);
  } else {
    $stmt = $pdo->query('SELECT id, name, course_id, capacity FROM groups');
    json(['groups' => $stmt->fetchAll()]);
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $name = trim($input['name'] ?? '');
  $course_id = (int)($input['course_id'] ?? 0);
  $capacity = isset($input['capacity']) ? (int)$input['capacity'] : null;
  if ($name === '' || !$course_id) json(['error' => 'missing_fields'], 400);
  $stmt = $pdo->prepare('INSERT INTO groups (name, course_id, capacity) VALUES (?,?,?)');
  $stmt->execute([$name, $course_id, $capacity]);
  json(['id' => (int)$pdo->lastInsertId()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
  $id = (int)($q['id'] ?? 0);
  if (!$id) json(['error' => 'missing_id'], 400);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $fields = [];
  $values = [];
  foreach (['name','course_id','capacity'] as $k) {
    if (isset($input[$k])) { $fields[] = "$k = ?"; $values[] = $input[$k]; }
  }
  if (!$fields) json(['error' => 'no_fields'], 400);
  $values[] = $id;
  $stmt = $pdo->prepare('UPDATE groups SET '.implode(',', $fields).' WHERE id = ?');
  $stmt->execute($values);
  json(['ok' => true]);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$id) json(['error' => 'missing_id'], 400);
  $stmt = $pdo->prepare('DELETE FROM groups WHERE id = ?');
  $stmt->execute([$id]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

