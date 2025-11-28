<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
function sessionOwnedByTeacher(PDO $pdo, int $teacherId, int $sessionId): bool {
  $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM sessions s JOIN groups g ON g.id = s.group_id JOIN courses c ON c.id = g.course_id WHERE s.id = ? AND c.teacher_id = ?');
  $stmt->execute([$sessionId, $teacherId]);
  $row = $stmt->fetch();
  return (int)($row['c'] ?? 0) > 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  $sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
  if (!$sessionId) json(['error' => 'missing_session'], 400);
  $stmt = $pdo->prepare('SELECT a.id, a.session_id, a.student_id, a.status, a.marked_at, u.name, u.uid FROM attendance a JOIN users u ON u.id = a.student_id WHERE a.session_id = ?');
  $stmt->execute([$sessionId]);
  json(['attendance' => $stmt->fetchAll()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'teacher') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $session_id = (int)($input['session_id'] ?? 0);
  $student_id = (int)($input['student_id'] ?? 0);
  $status = $input['status'] ?? '';
  if (!$session_id || !$student_id || !in_array($status, ['present','absent','late'], true)) json(['error' => 'missing_fields'], 400);
  if (!sessionOwnedByTeacher($pdo, (int)$_SESSION['user']['id'], $session_id)) json(['error' => 'forbidden'], 403);
  $chk = $pdo->prepare('SELECT s.group_id FROM sessions s WHERE s.id = ?');
  $chk->execute([$session_id]);
  $row = $chk->fetch();
  if (!$row) json(['error' => 'invalid_session'], 400);
  $group_id = (int)$row['group_id'];
  $en = $pdo->prepare('SELECT COUNT(*) AS c FROM enrollments WHERE group_id = ? AND student_id = ?');
  $en->execute([$group_id, $student_id]);
  $c = $en->fetch();
  if ((int)($c['c'] ?? 0) === 0) json(['error' => 'not_enrolled'], 400);
  $ins = $pdo->prepare('INSERT INTO attendance (session_id, student_id, status, marked_by) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_at = CURRENT_TIMESTAMP, marked_by = VALUES(marked_by)');
  $ins->execute([$session_id, $student_id, $status, (int)$_SESSION['user']['id']]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

