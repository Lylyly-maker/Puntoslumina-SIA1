<?php
// users.php: accounts. password_hash is NEVER sent back.
//   GET            -> coordinator sees everyone, a student sees only themselves
//   POST           -> coordinator creates an account
//   PUT    ?id=    -> coordinator changes name and role
//   DELETE ?id=    -> coordinator deletes an account
require __DIR__ . '/db.php';
require __DIR__ . '/_auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $me = require_role('student', 'coordinator');
        if ($me['role'] === 'coordinator') {
            $rows = db()->query('SELECT id, student_id, name, role FROM users ORDER BY name')->fetchAll();
        } else {
            $st = db()->prepare('SELECT id, student_id, name, role FROM users WHERE id = ?');
            $st->execute([$me['id']]);
            $rows = $st->fetchAll();
        }
        json_out($rows);

    case 'POST':
        require_role('coordinator');
        $in = json_in();
        $studentId = trim((string)($in['student_id'] ?? ''));
        $name = trim((string)($in['name'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $role = (string)($in['role'] ?? 'student');

        if ($studentId === '' || mb_strlen($studentId) > 20) json_out(['error' => 'student_id is required (max 20 characters)'], 400);
        if ($name === '' || mb_strlen($name) > 100) json_out(['error' => 'Name is required (max 100 characters)'], 400);
        if (strlen($password) < 8) json_out(['error' => 'Password must be at least 8 characters'], 400);
        if (!in_array($role, ['student', 'coordinator'], true)) json_out(['error' => 'Role must be student or coordinator'], 400);

        try {
            $st = db()->prepare('INSERT INTO users (student_id, name, password_hash, role) VALUES (?, ?, ?, ?)');
            $st->execute([$studentId, $name, password_hash($password, PASSWORD_DEFAULT), $role]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') json_out(['error' => 'That student_id already exists'], 409);
            throw $e;
        }
        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $in = json_in();
        $name = trim((string)($in['name'] ?? ''));
        $role = (string)($in['role'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) json_out(['error' => 'Name is required (max 100 characters)'], 400);
        if (!in_array($role, ['student', 'coordinator'], true)) json_out(['error' => 'Role must be student or coordinator'], 400);

        $chk = db()->prepare('SELECT id FROM users WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) json_out(['error' => 'User not found'], 404);

        $st = db()->prepare('UPDATE users SET name = ?, role = ? WHERE id = ?');
        $st->execute([$name, $role, $id]);
        json_out(['ok' => true]);

    case 'DELETE':
        $me = require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        if ($id === $me['id']) json_out(['error' => 'You cannot delete your own account'], 409);
        $st = db()->prepare('DELETE FROM users WHERE id = ?');
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(['error' => 'User not found'], 404);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}