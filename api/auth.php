<?php
// auth.php: three actions. Log in, who am I, log out.
//   POST auth.php?action=login   body: {"student_id": "...", "password": "..."}
//   GET  auth.php?action=me
//   POST auth.php?action=logout
require __DIR__ . '/db.php';
require __DIR__ . '/_auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $in = json_in();
    $studentId = trim((string)($in['student_id'] ?? ''));
    $password  = (string)($in['password'] ?? '');
    if ($studentId === '' || $password === '') {
        json_out(['error' => 'student_id and password are required'], 400);
    }

    $st = db()->prepare('SELECT id, student_id, name, password_hash, role FROM users WHERE student_id = ?');
    $st->execute([$studentId]);
    $user = $st->fetch();

    // One message for both mistakes, so nobody can learn which student IDs exist.
    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_out(['error' => 'Wrong student ID or password'], 401);
    }

    session_regenerate_id(true);           // new session ID after login
    $_SESSION['user'] = [
        'id'         => (int)$user['id'],
        'student_id' => $user['student_id'],
        'name'       => $user['name'],
        'role'       => $user['role'],
    ];
    json_out($_SESSION['user']);           // never send password_hash back
}

if ($method === 'GET' && $action === 'me') {
    $user = current_user();
    if (!$user) {
        json_out(['error' => 'Not logged in'], 401);
    }
    json_out($user);
}

if ($method === 'POST' && $action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_out(['ok' => true]);
}

json_out(['error' => 'Unknown action'], 400);