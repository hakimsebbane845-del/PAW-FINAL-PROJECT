<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
  if ($id) {
    $stmt = $pdo->prepare('SELECT id, uid, name, email, role, status FROM users WHERE id = ?');
    $stmt->execute([$id]);
    json(['user' => $stmt->fetch()]);
  } else {
    $stmt = $pdo->query('SELECT id, uid, name, email, role, status FROM users');
    json(['users' => $stmt->fetchAll()]);
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $input = json_decode(file_get_contents('php://input'), true) ?: [];
  $uid = trim($input['uid'] ?? '');
  $name = trim($input['name'] ?? '');
  $email = trim($input['email'] ?? '');
  $password = $input['password'] ?? '';
  $role = $input['role'] ?? 'student';
  $status = $input['status'] ?? 'active';
  if ($email === '' || $password === '' || $name === '' || $uid === '') json(['error' => 'missing_fields'], 400);
  $hash = password_hash($password, PASSWORD_BCRYPT);
  $stmt = $pdo->prepare('INSERT INTO users (uid, name, email, password_hash, role, status) VALUES (?,?,?,?,?,?)');
  $stmt->execute([$uid, $name, $email, $hash, $role, $status]);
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
  foreach (['uid','name','email','role','status'] as $k) {
    if (isset($input[$k])) { $fields[] = "$k = ?"; $values[] = $input[$k]; }
  }
  if (isset($input['password']) && $input['password'] !== '') { $fields[] = 'password_hash = ?'; $values[] = password_hash($input['password'], PASSWORD_BCRYPT); }
  if (!$fields) json(['error' => 'no_fields'], 400);
  $values[] = $id;
  $stmt = $pdo->prepare('UPDATE users SET '.implode(',', $fields).' WHERE id = ?');
  $stmt->execute($values);
  json(['ok' => true]);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
  if (!isset($_SESSION['user'])) json(['error' => 'unauthenticated'], 401);
  if ($_SESSION['user']['role'] !== 'admin') json(['error' => 'forbidden'], 403);
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if (!$id) json(['error' => 'missing_id'], 400);
  $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
  $stmt->execute([$id]);
  json(['ok' => true]);
}
json(['error' => 'method_not_allowed'], 405);
?>

