<?php
// save_nickname.php — Saves user's preferred display name after onboarding
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false]);
    exit;
}

$nickname = trim($_POST['nickname'] ?? '');
if (strlen($nickname) < 1 || strlen($nickname) > 50) {
    echo json_encode(['ok' => false, 'msg' => 'Invalid name']);
    exit;
}

$userId   = (int)$_SESSION['user_id'];
$nickname = mysqli_real_escape_string($conn, $nickname);

// Update username to preferred name
mysqli_query($conn, "UPDATE users SET username='$nickname' WHERE id=$userId");
$_SESSION['username'] = $nickname;

echo json_encode(['ok' => true]);
?>
