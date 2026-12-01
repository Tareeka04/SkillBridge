<?php
require_once __DIR__ . '/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$uid = current_user_id();
$sql = "SELECT u.id AS user_id, uc.career_id, c.career_name,
    COALESCE((SELECT percentage FROM assessment_attempts a WHERE a.user_id=u.id AND a.career_id=uc.career_id ORDER BY a.id DESC LIMIT 1),0) assessment_score,
    COALESCE((SELECT AVG(score) FROM challenge_submissions cs JOIN practice_challenges pc ON pc.id=cs.challenge_id WHERE cs.user_id=u.id AND pc.career_id=uc.career_id),0) practice_score,
    COALESCE((SELECT percentage FROM mastery_attempts m WHERE m.user_id=u.id AND m.career_id=uc.career_id ORDER BY m.id DESC LIMIT 1),0) mastery_score,
    COALESCE((SELECT AVG(score) FROM challenge_submissions cs JOIN practice_challenges pc ON pc.id=cs.challenge_id WHERE cs.user_id=u.id AND pc.career_id=uc.career_id AND cs.status='Passed'),0) challenge_score
    FROM users u JOIN user_careers uc ON uc.user_id=u.id JOIN careers c ON c.id=uc.career_id
    WHERE u.id=? LIMIT 1";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not prepare learner analytics export.']);
    exit;
}
$stmt->bind_param('i', $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

// Only the signed-in learner's score summary is returned. Names and email addresses are excluded.
echo json_encode([
    'generated_at' => date('c'),
    'rows' => $row ? [$row] : [],
    'mode' => 'authenticated_current_user'
], JSON_UNESCAPED_UNICODE);
?>
