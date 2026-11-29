<?php
// proofs.php: proof of participation for a claim (file_path only; real uploads come later).
//   GET   (?claim_id=)  -> student: proofs of own claims | coordinator: all proofs
//   POST                -> student adds another proof to their own claim
//   PUT    ?id=         -> student replaces the file_path of their own proof (claim must still be pending)
//   DELETE ?id=         -> coordinator deletes a proof
require __DIR__ . '/db.php';
require __DIR__ . '/_auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $me = require_role('student', 'coordinator');
        $claimId = (int)($_GET['claim_id'] ?? 0);   // 0 = no filter
        if ($me['role'] === 'student') {
            // JOIN to point_claims so a student only sees proofs of THEIR claims.
            $st = db()->prepare('SELECT p.id, p.claim_id, p.file_path, p.uploaded_at FROM proofs p JOIN point_claims c ON c.id = p.claim_id WHERE c.student_id = ? AND (? = 0 OR p.claim_id = ?) ORDER BY p.id DESC');
            $st->execute([$me['id'], $claimId, $claimId]);
        } else {
            $st = db()->prepare('SELECT id, claim_id, file_path, uploaded_at FROM proofs WHERE (? = 0 OR claim_id = ?) ORDER BY id DESC');
            $st->execute([$claimId, $claimId]);
        }
        json_out($st->fetchAll());

    case 'POST':
        $me = require_role('student');
        $in = json_in();
        $claimId = (int)($in['claim_id'] ?? 0);
        $filePath = trim((string)($in['file_path'] ?? ''));
        if (!$claimId) json_out(['error' => 'claim_id is required'], 400);
        if ($filePath === '' || mb_strlen($filePath) > 255) json_out(['error' => 'file_path is required (max 255 characters)'], 400);

        // The claim must exist AND belong to this student.
        $chk = db()->prepare('SELECT id FROM point_claims WHERE id = ? AND student_id = ?');
        $chk->execute([$claimId, $me['id']]);
        if (!$chk->fetch()) json_out(['error' => 'Claim not found'], 404);

        $st = db()->prepare('INSERT INTO proofs (claim_id, file_path) VALUES (?, ?)');
        $st->execute([$claimId, $filePath]);
        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        $me = require_role('student');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $in = json_in();
        $filePath = trim((string)($in['file_path'] ?? ''));
        if ($filePath === '' || mb_strlen($filePath) > 255) json_out(['error' => 'file_path is required (max 255 characters)'], 400);

        $chk = db()->prepare('SELECT c.status FROM proofs p JOIN point_claims c ON c.id = p.claim_id WHERE p.id = ? AND c.student_id = ?');
        $chk->execute([$id, $me['id']]);
        $claim = $chk->fetch();
        if (!$claim) json_out(['error' => 'Proof not found'], 404);
        if ($claim['status'] !== 'pending') json_out(['error' => 'The claim was already reviewed, so the proof is locked'], 409);

        $st = db()->prepare('UPDATE proofs SET file_path = ? WHERE id = ?');
        $st->execute([$filePath, $id]);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('coordinator');
        if (!$id) json_out(['error' => 'Missing id'], 400);
        $st = db()->prepare('DELETE FROM proofs WHERE id = ?');
        $st->execute([$id]);
        if ($st->rowCount() === 0) json_out(['error' => 'Proof not found'], 404);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}