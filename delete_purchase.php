<?php
require_once __DIR__ . '/config/session.php';

require_once __DIR__ . '/config/database.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = (int)$_SESSION['user_id'];

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Check security token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Invalid security token.');
}

// Check purchase ID
$purchaseID = filter_var(
    $_POST['purchase_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$purchaseID || $purchaseID < 1) {
    http_response_code(400);
    exit('Invalid purchase ID.');
}

// Delete only the logged-in user's purchase
$stmt = $pdo->prepare(
    "DELETE FROM Purchases
     WHERE PurchaseID = ? AND UserID = ?"
);

$stmt->execute([$purchaseID, $userID]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit('Purchase not found.');
}

// Return to the game library
header('Location: my_purchases.php?deleted=1');
exit;
