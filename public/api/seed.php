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
$out = [];
$out[] = ensureUser($pdo, 'S0001', 'Étudiant Test', 'etudiant@test.local', 'pass123', 'student');
$out[] = ensureUser($pdo, 'T0001', 'Professeur Test', 'prof@test.local', 'pass123', 'teacher');
$out[] = ensureUser($pdo, 'A0001', 'Admin Test', 'admin@test.local', 'pass123', 'admin');
json(['seeded' => $out]);
?>

