<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
function teacherOwnsGroup(PDO $pdo, int $teacherId, int $groupId): bool {
  $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM groups g JOIN courses c ON c.id = g.course_id WHERE g.id = ? AND c.teacher_id = ?');
  $stmt->execute([$groupId, $teacherId]);
  $row = $stmt->fetch();
  return (int)($row['c'] ?? 0) > 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : null;
  if ($groupId) {
    $stmt = $pdo->prepare('SELECT id, group_id, date, status, opened_by, closed_at FROM sessions WHERE group_id = ? ORDER BY date DESC, id DESC');
    $stmt->execute([$groupId]);
    json(['sessions' => $stmt->fetchAll()]);
  } else {
    $stmt = $pdo->query('SELECT id, group_id, date, status, opened_by, closed_at FROM sessions ORDER BY date DESC, id DESC');
    json(['sessions' => $stmt->fetchAll()]);
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'teacher') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $group_id = (int)($input['group_id'] ?? 0);
  $date = $input['date'] ?? date('Y-m-d');
  if (!$group_id) json(['error' => 'missing_group'], 400);
  if (!teacherOwnsGroup($pdo, (int)$_SESSION['user']['id'], $group_id)) json(['error' => 'forbidden'], 403);
  $stmt = $pdo->prepare('INSERT INTO sessions (group_id, date, status, opened_by) VALUES (?,?,"open",?)');
  try {
    $stmt->execute([$group_id, $date, (int)$_SESSION['user']['id']]);
  } catch (PDOException $e) {
    json(['error' => 'duplicate_or_invalid'], 400);
  }
  json(['id' => (int)$pdo->lastInsertId()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'teacher') json(['error' => 'forbidden'], 403);
  parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
  $id = (int)($q['id'] ?? 0);
  if (!$id) json(['error' => 'missing_id'], 400);
  $check = $pdo->prepare('SELECT s.id, s.group_id FROM sessions s WHERE s.id = ?');
  $check->execute([$id]);
  $s = $check->fetch();
  if (!$s) json(['error' => 'not_found'], 404);
  if (!teacherOwnsGroup($pdo, (int)$_SESSION['user']['id'], (int)$s['group_id'])) json(['error' => 'forbidden'], 403);
  $stmt = $pdo->prepare('UPDATE sessions SET status = "closed", closed_at = CURRENT_TIMESTAMP WHERE id = ?');
  $stmt->execute([$id]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

