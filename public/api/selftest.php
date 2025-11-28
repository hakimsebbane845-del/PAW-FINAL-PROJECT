<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
function ensureUser(PDO $pdo, string $uid, string $name, string $email, string $password, string $role): array {
  $stmt = $pdo->prepare('SELECT id, uid, name, email, role FROM users WHERE email = ? LIMIT 1');
  $stmt->execute([$email]);
  $u = $stmt->fetch();
  if ($u) return $u;
  $hash = password_hash($password, PASSWORD_BCRYPT);
  $ins = $pdo->prepare('INSERT INTO users (uid, name, email, password_hash, role, status) VALUES (?,?,?,?,?,"active")');
  $ins->execute([$uid, $name, $email, $hash, $role]);
  $id = (int)$pdo->lastInsertId();
  return ['id'=>$id,'uid'=>$uid,'name'=>$name,'email'=>$email,'role'=>$role];
}
try {
  $pdo->query('SELECT 1');
} catch (Throwable $e) {
  json(['ok'=>false,'error'=>'db_connection_failed']);
}
$teacher = ensureUser($pdo, 'T0001', 'Professeur Test', 'prof@test.local', 'pass123', 'teacher');
$student = ensureUser($pdo, 'S0001', 'Étudiant Test', 'etudiant@test.local', 'pass123', 'student');
$admin   = ensureUser($pdo, 'A0001', 'Admin Test', 'admin@test.local', 'pass123', 'admin');
$code = 'TEST101';
$course = null;
$stmt = $pdo->prepare('SELECT id, code, title, semester, teacher_id FROM courses WHERE code = ?');
$stmt->execute([$code]);
$course = $stmt->fetch();
if (!$course) {
  $ins = $pdo->prepare('INSERT INTO courses (code, title, semester, teacher_id) VALUES (?,?,?,?)');
  $ins->execute([$code, 'Cours de Test', 'S1', (int)$teacher['id']]);
  $cid = (int)$pdo->lastInsertId();
  $course = ['id'=>$cid,'code'=>$code,'title'=>'Cours de Test','semester'=>'S1','teacher_id'=>$teacher['id']];
}
$group = null;
$stmt = $pdo->prepare('SELECT id, name, course_id, capacity FROM groups WHERE course_id = ? AND name = ?');
$stmt->execute([(int)$course['id'], 'G1']);
$group = $stmt->fetch();
if (!$group) {
  $ins = $pdo->prepare('INSERT INTO groups (name, course_id, capacity) VALUES (?,?,?)');
  $ins->execute(['G1', (int)$course['id'], 50]);
  $gid = (int)$pdo->lastInsertId();
  $group = ['id'=>$gid,'name'=>'G1','course_id'=>$course['id'],'capacity'=>50];
}
$en = $pdo->prepare('SELECT id FROM enrollments WHERE student_id = ? AND group_id = ?');
$en->execute([(int)$student['id'], (int)$group['id']]);
$enr = $en->fetch();
if (!$enr) {
  $ins = $pdo->prepare('INSERT INTO enrollments (student_id, group_id) VALUES (?,?)');
  $ins->execute([(int)$student['id'], (int)$group['id']]);
}
$today = date('Y-m-d');
$stmt = $pdo->prepare('SELECT id, status FROM sessions WHERE group_id = ? AND date = ?');
$stmt->execute([(int)$group['id'], $today]);
$sess = $stmt->fetch();
if (!$sess) {
  $ins = $pdo->prepare('INSERT INTO sessions (group_id, date, status, opened_by) VALUES (?,?,"open",?)');
  $ins->execute([(int)$group['id'], $today, (int)$teacher['id']]);
  $sid = (int)$pdo->lastInsertId();
  $sess = ['id'=>$sid,'status'=>'open'];
}
$sid = (int)$sess['id'];
$insAtt = $pdo->prepare('INSERT INTO attendance (session_id, student_id, status, marked_by) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE status = VALUES(status), marked_at = CURRENT_TIMESTAMP, marked_by = VALUES(marked_by)');
$insAtt->execute([$sid, (int)$student['id'], 'present', (int)$teacher['id']]);
$attQ = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM attendance WHERE session_id = ? GROUP BY status');
$attQ->execute([$sid]);
$att = $attQ->fetchAll();
json([
  'ok' => true,
  'db' => 'connected',
  'teacher' => $teacher,
  'student' => $student,
  'course' => $course,
  'group' => $group,
  'session' => ['id'=>$sid,'date'=>$today,'status'=>$sess['status']],
  'attendance_summary' => $att
]);
?>

