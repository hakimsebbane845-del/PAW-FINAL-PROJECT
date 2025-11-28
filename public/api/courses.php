<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $teacherId = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : null;
  $studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : null;
  if ($teacherId) {
    $stmt = $pdo->prepare('SELECT id, code, title, semester, teacher_id FROM courses WHERE teacher_id = ?');
    $stmt->execute([$teacherId]);
    json(['courses' => $stmt->fetchAll()]);
  } elseif ($studentId) {
    $stmt = $pdo->prepare('SELECT DISTINCT c.id, c.code, c.title, c.semester, c.teacher_id FROM courses c JOIN groups g ON g.course_id = c.id JOIN enrollments e ON e.group_id = g.id WHERE e.student_id = ?');
    $stmt->execute([$studentId]);
    json(['courses' => $stmt->fetchAll()]);
  } else {
    $stmt = $pdo->query('SELECT id, code, title, semester, teacher_id FROM courses');
    json(['courses' => $stmt->fetchAll()]);
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $code = trim($input['code'] ?? '');
  $title = trim($input['title'] ?? '');
  $semester = trim($input['semester'] ?? '');
  $teacher_id = (int)($input['teacher_id'] ?? 0);
  if ($code === '' || $title === '' || $semester === '' || !$teacher_id) json(['error' => 'missing_fields'], 400);
  $stmt = $pdo->prepare('INSERT INTO courses (code, title, semester, teacher_id) VALUES (?,?,?,?)');
  $stmt->execute([$code, $title, $semester, $teacher_id]);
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
  foreach (['code','title','semester','teacher_id'] as $k) {
    if (isset($input[$k])) { $fields[] = "$k = ?"; $values[] = $input[$k]; }
  }
  if (!$fields) json(['error' => 'no_fields'], 400);
  $values[] = $id;
  $stmt = $pdo->prepare('UPDATE courses SET '.implode(',', $fields).' WHERE id = ?');
  $stmt->execute($values);
  json(['ok' => true]);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$id) json(['error' => 'missing_id'], 400);
  $stmt = $pdo->prepare('DELETE FROM courses WHERE id = ?');
  $stmt->execute([$id]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

