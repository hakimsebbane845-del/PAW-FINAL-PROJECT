<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
if ($email === '' || $password === '') json(['error' => 'missing_credentials'], 400);
$stmt = $pdo->prepare('SELECT id, uid, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$u = $stmt->fetch();
if (!$u) json(['error' => 'invalid_credentials'], 401);
if ($u['status'] !== 'active') json(['error' => 'inactive_account'], 403);
if (!password_verify($password, $u['password_hash'])) json(['error' => 'invalid_credentials'], 401);
$_SESSION['user'] = ['id' => $u['id'], 'uid' => $u['uid'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
json(['user' => $_SESSION['user']]);
?>

