<?php
// point_claims.php: a student claims the points of an activity, a coordinator reviews it.
//   GET                        -> student: own claims | coordinator: all claims (optional ?status=pending)
//   GET ?summary=1             -> KEY FEATURE: earned points vs required points
//                                 (coordinator adds &student_id=<users.id>)
//   POST                       -> student submits a claim for themselves (proof is required)
//   PUT    ?id=                -> coordinator approves or rejects
//   DELETE ?id=                -> coordinator deletes a claim
require __DIR__ . '/db.php';
require __DIR__ . '/_auth.php';
    
const REQUIRED_POINTS = 20;   // points a student must earn before graduating (change to your school's number)

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $me = require_role('student', 'coordinator');

        // ---------- KEY FEATURE: earned vs required, checked on the SERVER ----------
        if (isset($_GET['summary'])) {
            // A student can only ask about themselves. A coordinator names the student.
            $studentId = $me['role'] === 'student' ? $me['id'] : (int)($_GET['student_id'] ?? 0);
            if (!$studentId) json_out(['error' => 'student_id is required'], 400);

            $u = db()->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'student'");
            $u->execute([$studentId]);
            $student = $u->fetch();
            if (!$student) json_out(['error' => 'Student not found'], 404);

            // Only APPROVED claims are added up.
            $st = db()->prepare("SELECT COALESCE(SUM(a.points), 0) FROM point_claims c JOIN activities a ON a.id = c.activity_id WHERE c.student_id = ? AND c.status = 'approved'");
            $st->execute([$studentId]);
            $earned = (int)$st->fetchColumn();

            json_out([
                'student_id'      => (int)$student['id'],
                'name'            => $student['name'],
                'earned_points'   => $earned,
                'required_points' => REQUIRED_POINTS,
                'remaining'       => max(0, REQUIRED_POINTS - $earned),
                'requirement_met' => $earned >= REQUIRED_POINTS,
            ]);
        }

        // ---------- normal list ----------
        if ($me['role'] === 'student') {
            $st = db()->prepare('SELECT c.id, c.activity_id, a.title AS activity_title, a.points, c.status, c.submitted_at FROM point_claims c JOIN activities a ON a.id = c.activity_id WHERE c.student_id = ? ORDER BY c.id DESC');
            $st->execute([$me['id']]);
            json_out($st->fetchAll());
        }

        $status = (string)($_GET['status'] ?? '');
        if ($status !== '' && !in_array($status, ['pending', 'approved', 'rejected'], true)) {
            json_out(['error' => 'status must be pending, approved or rejected'], 400);
        }
        // "? = ''" means: no status given, so do not filter.
        $st = db()->prepare("SELECT c.id, c.student_id, u.name AS student_name, c.activity_id, a.title AS activity_title, a.points, c.status, c.submitted_at FROM point_claims c JOIN users u ON u.id = c.student_id JOIN activities a ON a.id = c.activity_id WHERE (? = '' OR c.status = ?) ORDER BY c.id DESC");
        $st->execute([$status, $status]);
        json_out($st->fetchAll());

    case 'POST':
        $me = require_role('student');          // only students submit claims
        $in = json_in();
        $activityId = (int)($in['activity_id'] ?? 0);
        $filePath = trim((string)($in['file_path'] ?? ''));
        if (!$activityId) json_out(['error' => 'activity_id is required'], 400);
        if ($filePath === '' || mb_strlen($filePath) > 255) {
            json_out(['error' => 'Proof is required (file_path, max 255 characters)'], 400);
        }

        $chk = db()->prepare('SELECT id FROM activities WHERE id = ?');
        $chk->execute([$activityId]);
        if (!$chk->fetch()) json_out(['error' => 'Activity not found'], 404);

        // student_id comes from the SESSION, never from the request body,
        // so a student can only claim for themselves.
        // Claim + proof are saved together or not at all.
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO point_claims (student_id, activity_id) VALUES (?, ?)')->execute([$me['id'], $activityId]);
            $claimId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO proofs (claim_id, file_path) VALUES (?, ?)')->execute([$claimId, $filePath]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') json_out(['error' => 'You already claimed this activity'], 409);
            throw $e;
        }
        json_out(['id' => $claimId, 'status' => 'pending'], 201);

    case 'PUT':
        require_role('coordinator');            // only coordinators approve or reject
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $in = json_in();
        $status = (string)($in['status'] ?? '');
        if (!in_array($status, ['approved', 'rejected'], true)) {
            json_out(['error' => 'status must be approved or rejected'], 400);
        }

        $chk = db()->prepare('SELECT id FROM point_claims WHERE id = ?');
        $chk->execute([$id]);
        if (!$chk->fetch()) json_out(['error' => 'Claim not found'], 404);

        $st = db()->prepare('UPDATE point_claims SET status = ? WHERE id = ?');
        $st->execute([$status, $id]);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $st = db()->prepare('DELETE FROM point_claims WHERE id = ?');
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(['error' => 'Claim not found'], 404);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}