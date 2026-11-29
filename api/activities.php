<?php
// activities.php: seminars, outreach programs, competitions.
//   GET            -> any logged-in user can view
//   POST           -> coordinator adds an activity
//   PUT    ?id=    -> coordinator edits an activity
//   DELETE ?id=    -> coordinator deletes an activity
require __DIR__ . '/db.php';
require __DIR__ . '/_auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Reads and checks the JSON body. Used by POST and PUT.
function activity_input(): array {
    $in = json_in();
    $title = trim((string)($in['title'] ?? ''));
    $description = trim((string)($in['description'] ?? ''));
    $points = $in['points'] ?? null;
    $date = (string)($in['activity_date'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        json_out(['error' => 'Title is required (max 150 characters)'], 400);
    }
    if (!is_numeric($points) || (int)$points < 0) {
        json_out(['error' => 'Points must be a number, 0 or more'], 400);
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        json_out(['error' => 'activity_date must look like 2026-12-31'], 400);
    }
    return [$title, $description, (int)$points, $date];
}

switch ($method) {
    case 'GET':
        require_role('student', 'coordinator');
        $rows = db()->query('SELECT id, title, description, points, activity_date FROM activities ORDER BY activity_date DESC')->fetchAll();
        json_out($rows);

    case 'POST':
        require_role('coordinator');
        [$title, $description, $points, $date] = activity_input();
        $st = db()->prepare('INSERT INTO activities (title, description, points, activity_date) VALUES (?, ?, ?, ?)');
        $st->execute([$title, $description, $points, $date]);
        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        [$title, $description, $points, $date] = activity_input();

        // MySQL reports 0 changed rows when nothing changed, so check the record exists first.
        $chk = db()->prepare('SELECT id FROM activities WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) json_out(['error' => 'Activity not found'], 404);

        $st = db()->prepare('UPDATE activities SET title = ?, description = ?, points = ?, activity_date = ? WHERE id = ?');
        $st->execute([$title, $description, $points, $date, $id]);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $st = db()->prepare('DELETE FROM activities WHERE id = ?');
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(['error' => 'Activity not found'], 404);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}