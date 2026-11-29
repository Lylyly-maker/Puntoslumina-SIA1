<?php
// _auth.php: session + role helpers.
// Every endpoint file does: require __DIR__ . '/db.php'; require __DIR__ . '/_auth.php';
//
// Roles in PuntosLumina: 'student' and 'coordinator' (the Activity Coordinator).
// Login column: student_id.

if (session_status() === PHP_SESSION_NONE) {
    session_start();                       // PHP remembers the logged-in user in $_SESSION
}

// Returns the logged-in user (id, student_id, name, role) or null if nobody is logged in.
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

// The first line of every protected action.
//   not logged in  -> 401
//   wrong role     -> 403
// Otherwise it returns the user, so the caller can use $user['id'].
function require_role(string ...$roles): array {
    $user = current_user();
    if (!$user) {
        json_out(['error' => 'Not logged in'], 401);
    }
    if (!in_array($user['role'], $roles, true)) {
        json_out(['error' => 'Your role is not allowed to do this'], 403);
    }
    return $user;
}